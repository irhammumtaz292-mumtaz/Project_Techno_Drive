<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\QuotationLog;
use App\Models\QuotationVersion;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class QuotationWorkflow
{
    public function __construct(
        private readonly QuotationNumberService $numberService
    ) {}

    public function create(User $actor, array $data): Quotation
    {
        return DB::transaction(function () use ($actor, $data) {
            [$snapshot, $total, $marginPercent] = $this->buildSnapshotAndTotals($data);
            $header = $this->resolveHeaderAttributes($actor, $data);

            $quotation = Quotation::create(array_merge($header, [
                'no_quotation' => $this->numberService->nextNumber(
                    $header['perihal'],
                    $header['company_code'],
                    $header['initial_code'],
                    $header['tanggal_surat']
                ),
                'status' => QuotationStatus::DEAL,
                'valid_until' => $data['valid_until'] ?? $header['tanggal_surat']->copy()->addDays((int) config('quotation.valid_days', 30)),
                'total' => $total,
                'created_by' => $actor->id,
            ]));

            QuotationVersion::create([
                'quotation_id' => $quotation->id,
                'version_no' => 1,
                'snapshot' => $snapshot,
                'total' => $total,
                'margin_percent' => $marginPercent,
                'locked_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->log($quotation, $actor, 'created', ['version_no' => 1, 'total' => $total]);

            ActivityNotification::notifyRoles(
                ['Director'],
                'Quotation Baru Dibuat',
                "{$quotation->no_quotation} ({$quotation->display_title}) telah dibuat oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-file-earmark-check'
            );

            return $quotation->fresh(['latestVersion']);
        });
    }

    public function update(Quotation $quotation, User $actor, array $data): Quotation
    {
        if (! in_array($quotation->status, [QuotationStatus::DRAFT, QuotationStatus::DEAL], true)) {
            throw new DomainException('Quotation pada status ' . $quotation->status->label() . ' tidak dapat diubah.');
        }

        return DB::transaction(function () use ($quotation, $actor, $data) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $latest = $quotation->versions()->orderByDesc('version_no')->firstOrFail();

            [$newSnapshot, $newTotal, $newMargin] = $this->buildSnapshotAndTotals($data);
            $header = $this->resolveHeaderAttributes($actor, $data);
            $isNewVersion = $latest->isLocked() || $quotation->status === QuotationStatus::DEAL;

            $noQuotation = $isNewVersion
                ? $quotation->no_quotation
                : $this->numberService->rebuildNumber(
                    $quotation->no_quotation,
                    $header['perihal'],
                    $header['company_code'],
                    $header['initial_code'],
                    $header['tanggal_surat']
                );

            $quotation->update(array_merge($header, [
                'no_quotation' => $noQuotation,
                'valid_until' => $data['valid_until'] ?? $quotation->valid_until,
                'total' => $newTotal,
            ]));

            $versionNo = $latest->version_no + 1;
            QuotationVersion::create([
                'quotation_id' => $quotation->id,
                'version_no' => $versionNo,
                'snapshot' => $newSnapshot,
                'total' => $newTotal,
                'margin_percent' => $newMargin,
                'locked_at' => now(),
                'created_by' => $actor->id,
            ]);

            if ($quotation->status !== QuotationStatus::DEAL) {
                $quotation->status = QuotationStatus::DEAL;
                $quotation->save();
            }

            $this->log($quotation, $actor, 'revised', [
                'version_no' => $versionNo,
                'total' => $newTotal,
            ]);

            ActivityNotification::notifyRoles(
                ['Director'],
                'Quotation Direvisi',
                "{$quotation->no_quotation} direvisi ke v{$versionNo} oleh {$actor->name}.",
                route('quotations.show', $quotation),
                $actor->id,
                'bi-pencil-square'
            );

            return $quotation->fresh(['latestVersion']);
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

            $minMargin = (float) config('quotation.min_margin_percent', 10);
            if ((float) $latest->margin_percent < $minMargin) {
                throw new DomainException("Margin ({$latest->margin_percent}%) kurang dari batas minimum {$minMargin}%.");
            }

            $this->transition($quotation, QuotationStatus::MENUNGGU_APPROVAL);
            $this->log($quotation, $actor, 'submitted_for_approval', ['version_no' => $latest->version_no]);

            ActivityNotification::notifyRoles(
                ['Director'],
                'Menunggu Approval Quotation',
                "{$quotation->no_quotation} ({$quotation->display_title}) diajukan untuk approval.",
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

            $latest->update(['locked_at' => now()]);
            $quotation->approved_by = $actor->id;
            $quotation->approved_at = now();
            $this->transition($quotation, QuotationStatus::DEAL);

            $this->log($quotation, $actor, 'approved', ['version_no' => $latest->version_no]);

            ActivityNotification::notifyRoles(
                ['Supervisor'],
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
                ['Director'],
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
        $marginPercent = max(-9999999999.99, min(9999999999.99, $marginPercent));

        $ppnMode = $data['ppn_mode'] ?? 'exclude';
        $total = $ppnMode === 'include_11'
            ? round($subtotal * 1.11, 2)
            : round($subtotal, 2);

        $snapshot = [
            'contact_person' => trim((string) ($data['contact_person'] ?? '')),
            'detail_testing_item' => trim((string) ($data['detail_testing_item'] ?? '')),
            'items' => $items,
            'termin' => $data['termin'] ?? '',
            'asumsi' => $data['asumsi'] ?? '',
            'exclusion' => $data['exclusion'] ?? '',
            'ppn_mode' => $ppnMode,
        ];

        return [$snapshot, $total, $marginPercent];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveHeaderAttributes(User $actor, array $data): array
    {
        $perihal = strtoupper(trim((string) ($data['perihal'] ?? 'QTD')));
        if (! array_key_exists($perihal, Quotation::PERIHAL_OPTIONS)) {
            $perihal = 'QTD';
        }

        $companyCode = preg_replace('/[^A-Z0-9_-]+/', '', strtoupper(trim((string) ($data['company_code'] ?? 'TD'))));
        $companyCode = $companyCode !== '' ? $companyCode : 'TD';

        $initialCode = preg_replace('/[^A-Z0-9_-]+/', '', strtoupper(trim((string) ($data['initial_code'] ?? ''))));
        if ($initialCode === '') {
            $initialCode = 'SPV';
        }

        $tanggalSurat = ! empty($data['tanggal_surat'])
            ? Carbon::parse($data['tanggal_surat'])
            : Carbon::today();

        $salesUser = ! empty($data['sales_id']) ? User::find((int) $data['sales_id']) : null;
        if (! $salesUser && $actor->hasRole('Supervisor')) {
            $salesUser = $actor;
        }
        $salesName = $salesUser?->name ?? trim((string) ($data['sales_name'] ?? $actor->name));

        $perihalLabel = Quotation::PERIHAL_OPTIONS[$perihal] ?? $perihal;
        $judul = trim((string) ($data['judul'] ?? ''));
        if ($judul === '') {
            $judul = "{$perihalLabel} - {$data['customer_name']}";
        }

        return [
            'perihal' => $perihal,
            'company_code' => $companyCode,
            'initial_code' => $initialCode,
            'tanggal_surat' => $tanggalSurat,
            'judul' => $judul,
            'customer_name' => $data['customer_name'],
            'sales_id' => $salesUser?->id,
            'sales_name' => $salesName,
            'end_user_name' => $data['end_user_name'],
            'keterangan' => isset($data['keterangan']) ? trim((string) $data['keterangan']) : null,
        ];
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
