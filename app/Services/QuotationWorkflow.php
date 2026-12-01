<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\QuotationLog;
use App\Models\QuotationVerification;
use App\Models\QuotationVersion;
use App\Models\TestEquipment;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class QuotationWorkflow
{
    public function __construct(
        private readonly QuotationNumberService $numberService,
        private readonly EquipmentAvailabilityService $availabilityService
    ) {}

    public function create(User $actor, array $data): Quotation
    {
        return DB::transaction(function () use ($actor, $data) {
            [$snapshot, $total, $marginPercent] = $this->buildSnapshotAndTotals($data);

            $quotation = Quotation::create([
                'no_quotation' => $this->numberService->nextNumber(),
                'judul' => $data['judul'],
                'customer_id' => $data['customer_id'],
                'end_user_id' => $data['end_user_id'],
                'status' => QuotationStatus::SCOPE,
                'valid_until' => $data['valid_until'] ?? Carbon::today()->addDays(config('quotation.valid_days', 30)),
                'total' => $total,
                'created_by' => $actor->id,
            ]);

            QuotationVersion::create([
                'quotation_id' => $quotation->id,
                'version_no' => 1,
                'snapshot' => $snapshot,
                'total' => $total,
                'margin_percent' => $marginPercent,
                'created_by' => $actor->id,
            ]);

            foreach (['alat', 'biaya', 'pembayaran'] as $jenis) {
                QuotationVerification::create([
                    'quotation_id' => $quotation->id,
                    'jenis' => $jenis,
                    'status' => 'pending',
                ]);
            }

            $this->log($quotation, $actor, 'created', ['version_no' => 1, 'total' => $total]);

            ActivityNotification::notifyRoles(
                ['Logistics', 'Finance'],
                'Quotation Baru Dibuat',
                "{$quotation->no_quotation} ({$quotation->judul}) menunggu verifikasi.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-file-earmark-plus'
            );

            return $quotation->fresh(['latestVersion', 'verifications']);
        });
    }

    public function update(Quotation $quotation, User $actor, array $data): Quotation
    {
        if (! in_array($quotation->status, [QuotationStatus::SCOPE, QuotationStatus::DRAFT, QuotationStatus::DEAL], true)) {
            throw new DomainException('Quotation pada status ' . $quotation->status->label() . ' tidak dapat diubah.');
        }

        return DB::transaction(function () use ($quotation, $actor, $data) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $latest = $quotation->versions()->orderByDesc('version_no')->firstOrFail();

            [$newSnapshot, $newTotal, $newMargin] = $this->buildSnapshotAndTotals($data);
            $oldSnapshot = $latest->snapshot ?? [];

            $resetTargets = $this->detectAffectedVerifications(
                $oldSnapshot,
                (float) $latest->total,
                (float) $latest->margin_percent,
                $newSnapshot,
                $newTotal,
                $newMargin
            );

            $quotation->update([
                'judul' => $data['judul'],
                'customer_id' => $data['customer_id'],
                'end_user_id' => $data['end_user_id'],
                'valid_until' => $data['valid_until'] ?? $quotation->valid_until,
                'total' => $newTotal,
            ]);

            $isNewVersion = $latest->isLocked() || $quotation->status === QuotationStatus::DEAL;
            if ($isNewVersion) {
                $versionNo = $latest->version_no + 1;
                QuotationVersion::create([
                    'quotation_id' => $quotation->id,
                    'version_no' => $versionNo,
                    'snapshot' => $newSnapshot,
                    'total' => $newTotal,
                    'margin_percent' => $newMargin,
                    'created_by' => $actor->id,
                ]);
                $quotation->update([
                    'approved_by' => null,
                    'approved_at' => null,
                ]);
            } else {
                $versionNo = $latest->version_no;
                $latest->update([
                    'snapshot' => $newSnapshot,
                    'total' => $newTotal,
                    'margin_percent' => $newMargin,
                ]);
            }

            if ($resetTargets !== []) {
                $quotation->verifications()
                    ->whereIn('jenis', $resetTargets)
                    ->update([
                        'status' => 'pending',
                        'verified_by' => null,
                        'verified_at' => null,
                        'catatan' => null,
                    ]);
            }

            // Jika ada verifikasi direset atau revisi dari status deal/draft tidak lagi terverifikasi penuh, kembali ke scope
            if (($resetTargets !== [] || $isNewVersion) && $quotation->status !== QuotationStatus::SCOPE) {
                if (! $quotation->allVerified() || $isNewVersion) {
                    if ($isNewVersion && $resetTargets === []) {
                        // Revisi dari versi terkunci mewajibkan verifikasi ulang bila ada perubahan; jika tidak ada perubahan teknis pun tetap perlu re-approval
                        $quotation->status = QuotationStatus::DRAFT;
                    } else {
                        $quotation->status = QuotationStatus::SCOPE;
                    }
                    $quotation->save();
                }
            }

            $this->log($quotation, $actor, $isNewVersion ? 'revised' : 'updated', [
                'version_no' => $versionNo,
                'reset_verifications' => $resetTargets,
                'total' => $newTotal,
            ]);

            ActivityNotification::notifyRoles(
                ['Logistics', 'Finance'],
                $isNewVersion ? 'Revisi Quotation' : 'Perubahan Quotation',
                "{$quotation->no_quotation} diperbarui oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-pencil-square'
            );

            return $quotation->fresh(['latestVersion', 'verifications']);
        });
    }

    public function verify(
        Quotation $quotation,
        User $actor,
        string $jenis,
        string $decision,
        ?string $catatan = null,
        ?string $filePath = null
    ): QuotationVerification {
        if ($actor->id === $quotation->created_by) {
            throw new DomainException('Pembuat quotation tidak diperbolehkan memverifikasi quotation miliknya sendiri.');
        }

        if (! in_array($quotation->status, [QuotationStatus::SCOPE, QuotationStatus::DRAFT], true)) {
            throw new DomainException('Verifikasi hanya dapat dilakukan pada status Analisis Scope atau Draft.');
        }

        if (! in_array($jenis, ['alat', 'biaya', 'pembayaran'], true)) {
            throw new DomainException('Jenis verifikasi tidak valid.');
        }

        if (! in_array($decision, ['verified', 'rejected'], true)) {
            throw new DomainException('Keputusan verifikasi tidak valid.');
        }

        if ($decision === 'rejected' && trim((string) $catatan) === '') {
            throw new DomainException('Catatan alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($quotation, $actor, $jenis, $decision, $catatan, $filePath) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $latest = $quotation->versions()->orderByDesc('version_no')->firstOrFail();
            $verification = $quotation->verifications()->where('jenis', $jenis)->firstOrFail();

            if ($decision === 'verified') {
                if ($jenis === 'alat') {
                    $this->assertEquipmentReady($quotation, $latest->snapshot ?? []);
                } elseif ($jenis === 'biaya') {
                    $minMargin = (float) config('quotation.min_margin_percent', 10);
                    if ((float) $latest->margin_percent < $minMargin) {
                        throw new DomainException("Margin ({$latest->margin_percent}%) di bawah minimum ({$minMargin}%).");
                    }
                    if (empty($latest->snapshot['ppn_mode'])) {
                        throw new DomainException('Mode pajak (PPN) belum ditetapkan.');
                    }
                } elseif ($jenis === 'pembayaran') {
                    if (! $filePath && ! $verification->file_path) {
                        throw new DomainException('Bukti pembayaran klien wajib diunggah untuk verifikasi pembayaran.');
                    }
                }
            }

            $verification->update([
                'status' => $decision,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'catatan' => $catatan,
                'file_path' => $filePath ?? $verification->file_path,
            ]);

            if ($decision === 'verified' && $quotation->status === QuotationStatus::SCOPE && $quotation->allVerified()) {
                $this->transition($quotation, QuotationStatus::DRAFT);
            } elseif ($decision === 'rejected' && $quotation->status === QuotationStatus::DRAFT) {
                $this->transition($quotation, QuotationStatus::SCOPE);
            }

            $this->log($quotation, $actor, "verification_{$decision}", [
                'jenis' => $jenis,
                'catatan' => $catatan,
            ], $filePath);

            $statusText = $decision === 'verified' ? 'disetujui' : 'ditolak';
            ActivityNotification::notifyRoles(
                ['Supervisor'],
                'Verifikasi ' . ucfirst($jenis),
                "Verifikasi {$jenis} pada {$quotation->no_quotation} {$statusText} oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                $decision === 'verified' ? 'bi-check-circle' : 'bi-x-circle'
            );

            return $verification->fresh();
        });
    }

    public function submitForApproval(Quotation $quotation, User $actor): Quotation
    {
        return DB::transaction(function () use ($quotation, $actor) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $latest = $quotation->versions()->orderByDesc('version_no')->firstOrFail();

            if ($quotation->status !== QuotationStatus::DRAFT) {
                throw new DomainException('Hanya quotation berstatus Draft yang dapat diajukan ke Director.');
            }

            if (! $quotation->allVerified()) {
                throw new DomainException('Ketiga verifikasi (alat, biaya, pembayaran) harus berstatus verified.');
            }

            $minMargin = (float) config('quotation.min_margin_percent', 10);
            if ((float) $latest->margin_percent < $minMargin) {
                throw new DomainException("Margin ({$latest->margin_percent}%) kurang dari batas minimum {$minMargin}%.");
            }

            $this->transition($quotation, QuotationStatus::MENUNGGU_APPROVAL);
            $this->log($quotation, $actor, 'submitted_for_approval', ['version_no' => $latest->version_no]);

            ActivityNotification::notifyRoles(
                ['Director'],
                'Menunggu Approval Quotation',
                "{$quotation->no_quotation} ({$quotation->judul}) diajukan untuk approval.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-hourglass-split'
            );

            return $quotation->fresh();
        });
    }

    public function approve(Quotation $quotation, User $actor): Quotation
    {
        if ($actor->id === $quotation->created_by) {
            throw new DomainException('Pembuat quotation tidak diperbolehkan meng-approve quotation miliknya sendiri.');
        }

        return DB::transaction(function () use ($quotation, $actor) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $latest = $quotation->versions()->orderByDesc('version_no')->firstOrFail();

            if ($quotation->status !== QuotationStatus::MENUNGGU_APPROVAL) {
                throw new DomainException('Hanya quotation berstatus Menunggu Approval yang dapat disetujui.');
            }

            if (! $quotation->allVerified()) {
                throw new DomainException('Ketiga verifikasi harus berstatus verified sebelum disetujui.');
            }

            $latest->update(['locked_at' => now()]);
            $quotation->approved_by = $actor->id;
            $quotation->approved_at = now();
            $this->transition($quotation, QuotationStatus::DEAL);

            $this->log($quotation, $actor, 'approved', ['version_no' => $latest->version_no]);

            ActivityNotification::notifyRoles(
                ['Supervisor', 'Logistics', 'Finance'],
                'Quotation Disetujui (Deal)',
                "{$quotation->no_quotation} telah disetujui oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-award'
            );

            return $quotation->fresh(['latestVersion']);
        });
    }

    public function reject(Quotation $quotation, User $actor, string $reason): Quotation
    {
        if ($actor->id === $quotation->created_by) {
            throw new DomainException('Pembuat quotation tidak diperbolehkan me-reject quotation miliknya sendiri.');
        }

        if (trim($reason) === '') {
            throw new DomainException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($quotation, $actor, $reason) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();

            if ($quotation->status !== QuotationStatus::MENUNGGU_APPROVAL) {
                throw new DomainException('Hanya quotation berstatus Menunggu Approval yang dapat ditolak.');
            }

            $this->transition($quotation, QuotationStatus::DRAFT);
            $this->log($quotation, $actor, 'rejected', ['reason' => $reason]);

            ActivityNotification::notifyRoles(
                ['Supervisor'],
                'Quotation Ditolak',
                "{$quotation->no_quotation} dikembalikan ke Draft oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-x-octagon'
            );

            return $quotation->fresh();
        });
    }

    public function closeLost(Quotation $quotation, User $actor, string $reason): Quotation
    {
        if (trim($reason) === '') {
            throw new DomainException('Alasan pembatalan / closed lost wajib diisi.');
        }

        return DB::transaction(function () use ($quotation, $actor, $reason) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $this->transition($quotation, QuotationStatus::CLOSED_LOST);
            $quotation->update(['lost_reason' => $reason]);

            $this->log($quotation, $actor, 'closed_lost', ['reason' => $reason]);

            ActivityNotification::notifyRoles(
                ['Director', 'Logistics', 'Finance'],
                'Quotation Closed Lost',
                "{$quotation->no_quotation} ditandai Closed Lost oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-slash-circle'
            );

            return $quotation->fresh();
        });
    }

    private function transition(Quotation $quotation, QuotationStatus $target): void
    {
        if (! $quotation->status->canTransitionTo($target)) {
            throw new DomainException("Transisi status dari {$quotation->status->value} ke {$target->value} tidak diizinkan.");
        }

        $quotation->status = $target;
        $quotation->save();
    }

    /**
     * @return array{0: array, 1: float, 2: float}
     */
    private function buildSnapshotAndTotals(array $data): array
    {
        $items = array_values(array_map(function (array $item) {
            return [
                'deskripsi' => (string) $item['deskripsi'],
                'qty' => (float) $item['qty'],
                'satuan' => (string) ($item['satuan'] ?? 'unit'),
                'harga_satuan' => (float) $item['harga_satuan'],
                'biaya_satuan' => (float) ($item['biaya_satuan'] ?? 0),
            ];
        }, $data['items']));

        $subtotal = 0.0;
        $totalCost = 0.0;
        foreach ($items as $item) {
            $subtotal += $item['qty'] * $item['harga_satuan'];
            $totalCost += $item['qty'] * $item['biaya_satuan'];
        }

        $marginPercent = $subtotal > 0
            ? round((($subtotal - $totalCost) / $subtotal) * 100, 2)
            : 0.0;

        $ppnMode = $data['ppn_mode'] ?? 'exclude';
        $total = $ppnMode === 'include_11'
            ? round($subtotal * 1.11, 2)
            : round($subtotal, 2);

        $equipmentIds = array_values(array_unique(array_map('intval', $data['equipment_ids'] ?? [])));
        $rawQtys = $data['equipment_qty'] ?? [];
        $equipmentQuantities = [];
        $equipmentsSnapshot = [];
        foreach ($equipmentIds as $eqId) {
            $qty = max(1, (int) ($rawQtys[$eqId] ?? 1));
            $equipmentQuantities[$eqId] = $qty;
            $equipmentsSnapshot[] = [
                'equipment_id' => $eqId,
                'quantity' => $qty,
            ];
        }

        $snapshot = [
            'scope' => $data['scope'] ?? '',
            'items' => $items,
            'termin' => $data['termin'] ?? '',
            'asumsi' => $data['asumsi'] ?? '',
            'exclusion' => $data['exclusion'] ?? '',
            'ppn_mode' => $ppnMode,
            'rencana' => [
                'pic_id' => ! empty($data['pic_id']) ? (int) $data['pic_id'] : null,
                'staff_ids' => array_values(array_unique(array_map('intval', $data['staff_ids'] ?? []))),
                'equipment_ids' => $equipmentIds,
                'equipment_quantities' => $equipmentQuantities,
                'equipments' => $equipmentsSnapshot,
                'tgl_mulai' => $data['tgl_mulai'] ?? null,
                'tgl_selesai' => $data['tgl_selesai'] ?? null,
                'tgl_jatuh_tempo_kontrak' => $data['tgl_jatuh_tempo_kontrak'] ?? null,
                'deadline_laporan' => $data['deadline_laporan'] ?? null,
            ],
        ];

        return [$snapshot, $total, $marginPercent];
    }

    /**
     * @return list<string>
     */
    private function detectAffectedVerifications(
        array $oldSnapshot,
        float $oldTotal,
        float $oldMargin,
        array $newSnapshot,
        float $newTotal,
        float $newMargin
    ): array {
        $affected = [];

        $oldRencana = $oldSnapshot['rencana'] ?? [];
        $newRencana = $newSnapshot['rencana'] ?? [];
        if ($oldRencana != $newRencana) {
            $affected[] = 'alat';
        }

        $oldItems = $oldSnapshot['items'] ?? [];
        $newItems = $newSnapshot['items'] ?? [];
        $oldPpn = $oldSnapshot['ppn_mode'] ?? null;
        $newPpn = $newSnapshot['ppn_mode'] ?? null;
        if ($oldItems != $newItems || $oldPpn !== $newPpn || abs($oldTotal - $newTotal) > 0.001 || abs($oldMargin - $newMargin) > 0.001) {
            $affected[] = 'biaya';
        }

        if (abs($oldTotal - $newTotal) > 0.001) {
            $affected[] = 'pembayaran';
        }

        return $affected;
    }

    private function assertEquipmentReady(Quotation $quotation, array $snapshot): void
    {
        $rencana = $snapshot['rencana'] ?? [];
        $quantities = $this->availabilityService->extractQuantities($rencana);

        if ($quantities === []) {
            return;
        }

        $startDate = ! empty($rencana['tgl_mulai']) ? Carbon::parse($rencana['tgl_mulai']) : null;
        $endDate = ! empty($rencana['tgl_selesai']) ? Carbon::parse($rencana['tgl_selesai']) : $startDate;

        $this->availabilityService->assertAvailableForSchedule($quantities, $startDate, $endDate, $quotation->id);
    }

    private function log(Quotation $quotation, User $actor, string $event, array $data = [], ?string $filePath = null): void
    {
        QuotationLog::create([
            'quotation_id' => $quotation->id,
            'user_id' => $actor->id,
            'event' => $event,
            'data' => $data,
            'file_path' => $filePath,
        ]);
    }
}
