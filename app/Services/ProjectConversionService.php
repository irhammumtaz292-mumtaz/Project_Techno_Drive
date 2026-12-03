<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProjectConversionService
{
    public function convert(Quotation $quotation, User $actor, array $plan = []): Project
    {
        return DB::transaction(function () use ($quotation, $actor, $plan) {
            // Lock baris quotation agar tidak ada konversi ganda
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();

            // Guard: status harus deal
            if ($quotation->status !== QuotationStatus::DEAL) {
                throw new DomainException('Hanya quotation berstatus Deal yang dapat dikonversi menjadi proyek.');
            }

            // Guard: idempoten — jika sudah converted sebelumnya, kembalikan proyek yang ada
            if ($quotation->status === QuotationStatus::CONVERTED) {
                $existing = Project::where('quotation_id', $quotation->id)->firstOrFail();
                return $existing;
            }

            $version = $quotation->versions()->orderByDesc('version_no')->firstOrFail();
            $snapshot = $version->snapshot ?? [];
            $rencana = array_merge($snapshot['rencana'] ?? [], $plan);

            // Guard: versi harus terkunci
            if (! $version->locked_at) {
                throw new DomainException('Versi quotation belum terkunci.');
            }

            // Guard: data rencana wajib ada
            if (empty($rencana['tgl_mulai']) || empty($rencana['deadline_laporan']) || empty($rencana['tgl_jatuh_tempo_kontrak'])) {
                throw new DomainException('Jadwal proyek (tanggal mulai, deadline laporan, jatuh tempo kontrak) wajib diisi.');
            }

            $staffIds = array_values(array_unique(array_map('intval', $rencana['staff_ids'] ?? [])));

            // Guard: minimal 1 staff dengan role Staff
            if (empty($staffIds) || User::whereIn('id', $staffIds)->whereIn('role', ['Staff', 'staff'])->count() === 0) {
                throw new DomainException('Pilih minimal 1 Staff yang valid untuk ditugaskan pada proyek ini.');
            }

            // Guard: staff tidak boleh masih memiliki kontrak aktif pada proyek lain di rentang tanggal tersebut
            foreach ($staffIds as $staffId) {
                $conflict = Project::conflictingActiveContractForStaff(
                    $staffId,
                    (string) $rencana['tgl_mulai'],
                    (string) $rencana['tgl_jatuh_tempo_kontrak']
                );
                if ($conflict) {
                    $staffName = User::find($staffId)?->name ?? "ID #{$staffId}";
                    $endFormatted = Carbon::parse($conflict->tgl_jatuh_tempo_kontrak)->format('d/m/Y');
                    throw new DomainException("Staff {$staffName} tidak dapat ditugaskan karena masih memiliki kontrak aktif pada proyek \"{$conflict->name}\" s/d {$endFormatted}.");
                }
            }

            // Buat project dari data quotation dan rencana konversi
            $project = Project::create([
                'quotation_id'            => $quotation->id,
                'customer_name'           => $quotation->customer_name,
                'end_user_name'           => $quotation->end_user_name,
                'pic_id'                  => ! empty($rencana['pic_id']) ? (int) $rencana['pic_id'] : null,
                'name'                    => $quotation->display_title,
                'description'             => $quotation->keterangan ?: ($snapshot['detail_testing_item'] ?? null),
                'alat_uji'                => null,
                'progress_notes'          => null,
                'tgl_mulai'               => $rencana['tgl_mulai'],
                'tgl_selesai'             => $rencana['tgl_selesai'] ?? null,
                'tgl_jatuh_tempo_kontrak' => $rencana['tgl_jatuh_tempo_kontrak'],
                'deadline_laporan'        => $rencana['deadline_laporan'],
                'status_pekerjaan'        => 'On Progress',
                'nilai_pekerjaan'         => $version->total,
            ]);

            // Attach staff ke project
            if (! empty($staffIds)) {
                $project->staff()->attach($staffIds);
            }

            // Update status quotation ke converted
            $quotation->status = QuotationStatus::CONVERTED;
            $quotation->save();

            // Catat ke quotation_logs
            \App\Models\QuotationLog::create([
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
                ['Director'],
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
