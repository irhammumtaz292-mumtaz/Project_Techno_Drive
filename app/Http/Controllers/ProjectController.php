<?php

namespace App\Http\Controllers;

use App\Models\FinalReport;
use App\Models\Project;
use App\Models\TestEquipment;
use App\Notifications\ActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    // Supervisor, Director, Finance, Logistics lihat semua; Staff hanya proyek yang ditugaskan.
    public function index()
    {
        $user = Auth::user();
        $query = Project::with(['customer', 'endUser', 'staff'])->latest();

        if ($user && $user->hasRole('Staff') && ! $user->hasRole('Supervisor', 'Director', 'Finance', 'Logistics')) {
            $query->whereHas('staff', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        $projects = $query->paginate(10);
        return view('projects.index', compact('projects'));
    }

    public function show(Project $project)
    {
        $this->authorizeProjectView($project);

        $project->load(['customer', 'endUser', 'pic', 'staff', 'equipments', 'finalReports.uploader']);
        return view('projects.show', compact('project'));
    }

    public function complete(Project $project)
    {
        if ($project->status_pekerjaan === 'Completed') {
            return back()->with('error', 'Proyek ini sudah berstatus Completed.');
        }

        DB::transaction(function () use ($project) {
            $project->update(['status_pekerjaan' => 'Completed']);

            $project->equipments()->get()->each->syncStatusFromStock();
        });

        $actorId = Auth::id();
        ActivityNotification::notifyUsers(
            $project->staff()->get(),
            'Proyek Selesai',
            "Proyek \"{$project->name}\" telah ditandai selesai.",
            route('projects.show', $project),
            $actorId,
            'bi-check2-all'
        );
        ActivityNotification::notifyRoles(
            ['Supervisor', 'Director', 'Logistics'],
            'Proyek Selesai',
            "Proyek \"{$project->name}\" telah selesai dan alat uji dikembalikan.",
            route('projects.show', $project),
            $actorId,
            'bi-check2-all'
        );

        return back()->with('success', 'Proyek berhasil ditandai selesai dan alat uji telah dikembalikan ke status Tersedia.');
    }

    public function uploadFinalReport(Request $request, Project $project)
    {
        $this->authorizeProjectView($project);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,zip', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Final Report terlebih dahulu.',
            'file.mimes' => 'Format file harus PDF, DOC, DOCX, atau ZIP.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $path = $request->file('file')->store("final_reports/{$project->id}", 'local');

        FinalReport::create([
            'project_id' => $project->id,
            'user_id' => Auth::id(),
            'file_path' => $path,
            'upload_date' => now()->toDateString(),
            'status' => 'Pending',
        ]);

        ActivityNotification::notifyRoles(
            ['Supervisor', 'Director'],
            'Final Report Diunggah',
            "Staff mengunggah Final Report untuk proyek \"{$project->name}\".",
            route('projects.show', $project),
            Auth::id(),
            'bi-file-earmark-arrow-up'
        );

        return back()->with('success', 'Final Report berhasil diunggah.');
    }

    public function downloadFinalReport(Project $project, FinalReport $finalReport)
    {
        $this->authorizeProjectView($project);
        abort_unless((int) $finalReport->project_id === (int) $project->id, 404);
        abort_unless(Storage::disk('local')->exists($finalReport->file_path), 404, 'File laporan tidak ditemukan.');

        return Storage::disk('local')->download($finalReport->file_path, $finalReport->file_name);
    }

    public function reviewFinalReport(Request $request, Project $project, FinalReport $finalReport)
    {
        abort_unless((int) $finalReport->project_id === (int) $project->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'in:Approved,Rejected'],
            'reject_reason' => ['required_if:decision,Rejected', 'nullable', 'string', 'max:1000'],
        ], [
            'reject_reason.required_if' => 'Alasan penolakan wajib diisi jika memilih Reject.',
        ]);

        $finalReport->update([
            'status' => $validated['decision'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'reject_reason' => $validated['decision'] === 'Rejected' ? $validated['reject_reason'] : null,
        ]);

        $label = $validated['decision'] === 'Approved' ? 'disetujui (Approved)' : 'ditolak (Rejected)';

        ActivityNotification::notifyUsers(
            $project->staff()->get(),
            'Review Final Report',
            "Final Report proyek \"{$project->name}\" {$label}.",
            route('projects.show', $project),
            Auth::id(),
            $validated['decision'] === 'Approved' ? 'bi-file-earmark-check' : 'bi-file-earmark-x'
        );

        return back()->with('success', "Final Report berhasil {$label}.");
    }

    private function authorizeProjectView(Project $project): void
    {
        $user = Auth::user();
        if ($user && $user->hasRole('Staff') && ! $user->hasRole('Supervisor', 'Director', 'Finance', 'Logistics')) {
            abort_unless(
                $project->staff()->where('users.id', $user->id)->exists(),
                403,
                'Anda tidak ditugaskan pada proyek ini.'
            );
        }
    }
}
