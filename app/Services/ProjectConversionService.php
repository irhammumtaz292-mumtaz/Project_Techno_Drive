<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\ActivityNotification;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProjectConversionService
{
    public function convert(Quotation $quotation, User $actor): Project
    {
        return DB::transaction(function () use ($quotation, $actor) {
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
            $rencana = $snapshot['rencana'] ?? [];

            // Guard: versi harus terkunci (sudah disetujui Director)
            if (! $version->locked_at) {
                throw new DomainException('Versi quotation belum terkunci (belum disetujui Director).');
            }

            // Guard: data rencana wajib ada
            if (empty($rencana['tgl_mulai']) || empty($rencana['deadline_laporan']) || empty($rencana['tgl_jatuh_tempo_kontrak'])) {
                throw new DomainException('Rencana pelaksanaan (tanggal mulai, deadline laporan, jatuh tempo kontrak) belum lengkap di versi quotation.');
            }

            $staffIds = array_map('intval', $rencana['staff_ids'] ?? []);

            // Guard: minimal 1 staff dengan role Staff
            if (! empty($staffIds)) {
                $validStaff = User::whereIn('id', $staffIds)
                    ->whereIn('role', ['Staff', 'staff'])
                    ->count();
                if ($validStaff === 0) {
                    throw new DomainException('Tidak ada Staff yang valid ditugaskan pada rencana pelaksanaan quotation ini.');
                }
            }

            // Buat project dari data versi terkunci
            $project = Project::create([
                'quotation_id'            => $quotation->id,
                'customer_name'           => $quotation->customer_name,
                'end_user_name'           => $quotation->end_user_name,
                'pic_id'                  => ! empty($rencana['pic_id']) ? (int) $rencana['pic_id'] : null,
                'name'                    => $quotation->display_title,
                'description'             => $snapshot['scope'] ?? null,
                'alat_uji'                => $rencana['alat_uji'] ?? null,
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
