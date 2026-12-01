<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\QuotationLog;
use App\Models\TestEquipment;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProjectConversionService
{
    public function __construct(
        private readonly EquipmentAvailabilityService $availabilityService
    ) {}

    public function convert(Quotation $quotation, User $actor): Project
    {
        return DB::transaction(function () use ($quotation, $actor) {
            // Lock baris quotation agar tidak ada konversi ganda
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();

            // Guard: idempoten — jika sudah converted sebelumnya, kembalikan proyek yang ada
            if ($quotation->status === QuotationStatus::CONVERTED) {
                return Project::where('quotation_id', $quotation->id)->firstOrFail();
            }

            // Guard: status harus deal
            if ($quotation->status !== QuotationStatus::DEAL) {
                throw new DomainException('Hanya quotation berstatus Deal yang dapat dikonversi menjadi proyek.');
            }

            // Guard: ketiga verifikasi harus verified
            if (! $quotation->allVerified()) {
                throw new DomainException('Ketiga verifikasi (alat, biaya, pembayaran) harus berstatus verified sebelum konversi.');
            }

            $version = $quotation->versions()->orderByDesc('version_no')->firstOrFail();
            $snapshot = $version->snapshot ?? [];
            $rencana = $snapshot['rencana'] ?? [];

            // Guard: versi harus terkunci (sudah disetujui Director)
            if (! $version->locked_at) {
                throw new DomainException('Versi quotation belum terkunci (belum disetujui Director).');
            }

            // Guard: data rencana wajib ada
            if (empty($rencana['tgl_mulai']) || empty($rencana['deadline_laporan']) || empty($rencana['tgl_jatuh_tempo_kontrak'])) {
                throw new DomainException('Rencana pelaksanaan (tanggal mulai, deadline laporan, jatuh tempo kontrak) belum lengkap di versi quotation.');
            }

            // Guard: validasi PIC
            $picId = ! empty($rencana['pic_id']) ? (int) $rencana['pic_id'] : null;
            $picUser = $picId ? User::find($picId) : null;
            if (! $picUser || ! $picUser->hasRole('Supervisor', 'Staff')) {
                throw new DomainException('PIC Pelaksana tidak valid atau tidak ditemukan pada rencana pelaksanaan quotation ini.');
            }

            // Guard: seluruh Staff yang ditugaskan harus terdaftar dan memiliki role Staff (tanpa duplikat)
            $staffIds = array_values(array_unique(array_filter(array_map('intval', $rencana['staff_ids'] ?? []))));
            if ($staffIds === []) {
                throw new DomainException('Minimal 1 Staff wajib ditugaskan pada rencana pelaksanaan quotation ini.');
            }

            $validStaffCount = User::whereIn('id', $staffIds)
                ->get()
                ->filter(fn (User $u) => $u->hasRole('Staff'))
                ->count();
            if ($validStaffCount !== count($staffIds)) {
                throw new DomainException('Seluruh Staff yang ditugaskan harus terdaftar dan memiliki role Staff.');
            }

            // Lock record inventaris terkait dan validasi ulang kapasitas
            $quantities = $this->availabilityService->extractQuantities($rencana);
            if ($quantities !== []) {
                $startDate = Carbon::parse($rencana['tgl_mulai']);
                $endDate = ! empty($rencana['tgl_selesai']) ? Carbon::parse($rencana['tgl_selesai']) : $startDate;
                $this->availabilityService->assertAvailableForSchedule(
                    $quantities,
                    $startDate,
                    $endDate,
                    $quotation->id,
                    lockForUpdate: true
                );
            }

            // Buat project dari data versi terkunci
            $project = Project::create([
                'quotation_id'            => $quotation->id,
                'customer_id'             => $quotation->customer_id,
                'end_user_id'             => $quotation->end_user_id,
                'pic_id'                  => $picUser->id,
                'name'                    => $quotation->judul,
                'description'             => $snapshot['scope'] ?? null,
                'progress_notes'          => null,
                'tgl_mulai'               => $rencana['tgl_mulai'],
                'tgl_selesai'             => $rencana['tgl_selesai'] ?? null,
                'tgl_jatuh_tempo_kontrak' => $rencana['tgl_jatuh_tempo_kontrak'],
                'deadline_laporan'        => $rencana['deadline_laporan'],
                'status_pekerjaan'        => 'On Progress',
                'nilai_pekerjaan'         => $version->total,
            ]);

            // Attach staff ke project
            $project->staff()->attach($staffIds);

            // Attach alat beserta jumlah unit dan sinkronkan status logistik
            if ($quantities !== []) {
                $attachData = [];
                foreach ($quantities as $eqId => $qty) {
                    $attachData[$eqId] = ['qty' => $qty];
                }
                $project->equipments()->attach($attachData);

                TestEquipment::whereIn('id', array_keys($quantities))
                    ->get()
                    ->each(fn (TestEquipment $eq) => $this->availabilityService->syncStatus($eq));
            }

            // Update status quotation ke converted (reservasi quotation berakhir & berpindah ke alokasi project)
            $quotation->status = QuotationStatus::CONVERTED;
            $quotation->save();

            // Catat ke quotation_logs
            QuotationLog::create([
                'quotation_id' => $quotation->id,
                'user_id'      => $actor->id,
                'event'        => 'converted_to_project',
                'data'         => ['project_id' => $project->id],
            ]);

            ActivityNotification::notifyUsers(
                $project->staff()->get(),
                'Penugasan Proyek Baru',
                "Anda ditugaskan pada proyek \"{$project->name}\".",
                route('projects.show', $project),
                $actor->id,
                'bi-briefcase'
            );
            ActivityNotification::notifyRoles(
                ['Director', 'Logistics'],
                'Proyek Baru Dimulai',
                "Quotation {$quotation->no_quotation} dikonversi menjadi proyek \"{$project->name}\".",
                route('projects.show', $project),
                $actor->id,
                'bi-folder-plus'
            );

            return $project;
        });
    }
}
