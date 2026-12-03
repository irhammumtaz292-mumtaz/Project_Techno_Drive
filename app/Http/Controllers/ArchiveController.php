<?php

namespace App\Http\Controllers;

use App\Models\DocumentArchive;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ArchiveController extends Controller
{
    public function index(Request $request, string $type)
    {
        $label = $this->resolveLabel($type);

        $query = DocumentArchive::with(['quotation', 'uploader'])
            ->where('type', $type)
            ->latest('id');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhere('original_name', 'like', "%{$search}%")
                    ->orWhereHas('quotation', fn ($qt) => $qt->where('no_quotation', 'like', "%{$search}%"));
            });
        }

        $archives = $query->paginate(10)->withQueryString();

        return view('archives.index', compact('type', 'label', 'archives'));
    }

    public function create(string $type)
    {
        $label = $this->resolveLabel($type);
        $quotations = Quotation::with('project')->latest('id')->get();

        return view('archives.create', compact('type', 'label', 'quotations'));
    }

    public function store(Request $request, string $type)
    {
        $label = $this->resolveLabel($type);

        $validated = $request->validate([
            'quotation_id' => ['required', 'exists:quotations,id'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
        ], [
            'quotation_id.required' => 'Pilih quotation terlebih dahulu.',
            'file.required' => "Pilih file {$label} terlebih dahulu.",
            'file.mimes' => 'Format file harus PDF, DOC/DOCX, atau XLS/XLSX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $quotation = Quotation::with('project')->findOrFail($validated['quotation_id']);
        $file = $request->file('file');
        $path = $file->store("archives/{$type}", 'local');

        DocumentArchive::create([
            'type' => $type,
            'quotation_id' => $quotation->id,
            'customer_name' => $quotation->customer_name ?: '-',
            'project_name' => $quotation->project?->name ?: $quotation->display_title,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_by' => $request->user()->id,
        ]);

        return redirect()
            ->route("archives.{$type}.index")
            ->with('success', "File {$label} berhasil diunggah untuk {$quotation->no_quotation}.");
    }

    public function show(string $type, DocumentArchive $archive)
    {
        $this->resolveLabel($type);
        abort_unless($archive->type === $type, 404);
        abort_unless(Storage::disk('local')->exists($archive->file_path), 404, 'File arsip tidak ditemukan.');

        $safeName = str_replace(['"', "\r", "\n"], '', $archive->original_name);

        return response()->file(Storage::disk('local')->path($archive->file_path), [
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
        ]);
    }

    private function resolveLabel(string $type): string
    {
        abort_unless(array_key_exists($type, DocumentArchive::TYPES), 404);

        return DocumentArchive::TYPES[$type];
    }
}
