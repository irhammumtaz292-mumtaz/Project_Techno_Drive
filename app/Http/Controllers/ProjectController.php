<?php

namespace App\Http\Controllers;

use App\Models\FinalReport;
use App\Models\Project;
use App\Notifications\ActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    // Supervisor & Director lihat semua; Staff hanya proyek yang ditugaskan.
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Project::with(['staff', 'quotation'])->latest();

        if ($user && $user->hasRole('Staff') && ! $user->hasRole('Supervisor', 'Director')) {
            $query->whereHas('staff', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('end_user_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('quotation', fn ($qt) => $qt->where('no_quotation', 'like', "%{$search}%"));

                if (preg_match('/^PRJ-(\d{4})(\d+)$/i', $search, $m)) {
                    $q->orWhereHas('quotation', fn ($qt) => $qt->where('no_quotation', 'like', "%/{$m[1]}-{$m[2]}"));
                }
            });
        }

        $projects = $query->paginate(10)->withQueryString();
        return view('projects.index', compact('projects'));
    }

    public function show(Project $project)
    {
        $this->authorizeProjectView($project);

        $project->load(['pic', 'staff', 'quotation', 'finalReports.uploader']);
        return view('projects.show', compact('project'));
    }

    public function complete(Project $project)
    {
        if ($project->status_pekerjaan === 'Completed') {
            return back()->with('error', 'Proyek ini sudah berstatus Completed.');
        }

        if (! $project->finalReports()->where('status', 'Approved')->exists()) {
            return back()->with('error', 'Proyek hanya dapat ditandai selesai setelah Final Report disetujui (Approved).');
        }

        DB::transaction(function () use ($project) {
            $project->update(['status_pekerjaan' => 'Completed']);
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
            ['Supervisor', 'Director'],
            'Proyek Selesai',
            "Proyek \"{$project->name}\" telah selesai.",
            route('projects.show', $project),
            $actorId,
            'bi-check2-all'
        );

        return back()->with('success', 'Proyek berhasil ditandai selesai.');
    }

    public function uploadFinalReport(Request $request, Project $project)
    {
        $this->authorizeProjectView($project);

        if ($project->status_pekerjaan === 'Completed') {
            return back()->with('error', 'Proyek sudah selesai, tidak dapat mengunggah Final Report baru.');
        }

        $request->validate([
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip', 'max:10240'],
            'files' => ['required_without:file', 'array', 'min:1'],
            'files.*' => ['file', 'mimes:pdf,doc,docx,zip', 'max:10240'],
        ], [
            'files.required_without' => 'Pilih minimal 1 file Final Report terlebih dahulu.',
            'file.mimes' => 'Format file harus PDF, DOC, DOCX, atau ZIP.',
            'files.*.mimes' => 'Format file harus PDF, DOC, DOCX, atau ZIP.',
            'file.max' => 'Ukuran file maksimal 10 MB per file.',
            'files.*.max' => 'Ukuran file maksimal 10 MB per file.',
        ]);

        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = array_values((array) $request->file('files'));
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        foreach ($uploadedFiles as $uploadedFile) {
            $origName = basename((string) $uploadedFile->getClientOriginalName());
            $safeName = preg_replace('/[\\\\\/:*?"<>|]+/', '_', $origName) ?: 'laporan';
            $base = pathinfo($safeName, PATHINFO_FILENAME);
            $ext = pathinfo($safeName, PATHINFO_EXTENSION);
            $targetName = $safeName;
            $counter = 1;

            while (Storage::disk('local')->exists("final_reports/{$project->id}/{$targetName}")) {
                $targetName = $ext !== '' ? "{$base} ({$counter}).{$ext}" : "{$base} ({$counter})";
                $counter++;
            }

            $path = $uploadedFile->storeAs("final_reports/{$project->id}", $targetName, 'local');

            FinalReport::create([
                'project_id' => $project->id,
                'user_id' => Auth::id(),
                'file_path' => $path,
                'upload_date' => now()->toDateString(),
                'status' => 'Pending',
            ]);
        }

        $count = count($uploadedFiles);
        ActivityNotification::notifyRoles(
            ['Supervisor', 'Director'],
            'Final Report Diunggah',
            "Staff mengunggah {$count} Final Report untuk proyek \"{$project->name}\".",
            route('projects.show', $project),
            Auth::id(),
            'bi-file-earmark-arrow-up'
        );

        return back()->with('success', "{$count} Final Report berhasil diunggah.");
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

        if ($finalReport->status !== 'Pending') {
            return back()->with('error', 'Final Report ini sudah direview sebelumnya.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:Approved,Rejected'],
            'reject_reason' => ['required_if:decision,Rejected', 'nullable', 'string', 'max:1000'],
        ], [
            'reject_reason.required_if' => 'Alasan penolakan wajib diisi jika memilih Reject.',
        ]);

        $completedNow = false;
        DB::transaction(function () use ($project, $finalReport, $validated, &$completedNow) {
            $finalReport->update([
                'status' => $validated['decision'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'reject_reason' => $validated['decision'] === 'Rejected' ? $validated['reject_reason'] : null,
            ]);

            if ($validated['decision'] === 'Approved' && $project->status_pekerjaan !== 'Completed') {
                $project->update(['status_pekerjaan' => 'Completed']);
                $completedNow = true;
            }
        });

        $label = $validated['decision'] === 'Approved' ? 'disetujui (Approved)' : 'ditolak (Rejected)';

        ActivityNotification::notifyUsers(
            $project->staff()->get(),
            'Review Final Report',
            "Final Report proyek \"{$project->name}\" {$label}.",
            route('projects.show', $project),
            Auth::id(),
            $validated['decision'] === 'Approved' ? 'bi-file-earmark-check' : 'bi-file-earmark-x'
        );

        if ($completedNow) {
            $actorId = Auth::id();
            ActivityNotification::notifyUsers(
                $project->staff()->get(),
                'Proyek Selesai',
                "Proyek \"{$project->name}\" otomatis ditandai selesai karena Final Report telah disetujui.",
                route('projects.show', $project),
                $actorId,
                'bi-check2-all'
            );
            ActivityNotification::notifyRoles(
                ['Supervisor', 'Director'],
                'Proyek Selesai',
                "Proyek \"{$project->name}\" telah selesai.",
                route('projects.show', $project),
                $actorId,
                'bi-check2-all'
            );
        }

        return back()->with('success', "Final Report berhasil {$label}.");
    }

    private function authorizeProjectView(Project $project): void
    {
        $user = Auth::user();
        if ($user && $user->hasRole('Staff') && ! $user->hasRole('Supervisor', 'Director')) {
            abort_unless(
                $project->staff()->where('users.id', $user->id)->exists(),
                403,
                'Anda tidak ditugaskan pada proyek ini.'
            );
        }
    }
}
