<?php

namespace App\Http\Controllers;

use App\Enums\QuotationStatus;
use App\Http\Requests\SaveQuotationRequest;
use App\Models\Quotation;
use App\Models\QuotationVersion;
use App\Models\User;
use App\Services\ProjectConversionService;
use App\Services\QuotationWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class QuotationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly QuotationWorkflow $workflow,
        private readonly ProjectConversionService $conversionService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Quotation::class);

        $query = Quotation::with(['creator', 'sales', 'latestVersion'])
            ->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($perihal = $request->query('perihal')) {
            $query->where('perihal', $perihal);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('no_quotation', 'like', "%{$search}%")
                    ->orWhere('perihal', 'like', "%{$search}%")
                    ->orWhere('company_code', 'like', "%{$search}%")
                    ->orWhere('initial_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('sales_name', 'like', "%{$search}%")
                    ->orWhere('end_user_name', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('judul', 'like', "%{$search}%");
            });
        }

        $quotations = $query->paginate(10)->withQueryString();
        $statuses = QuotationStatus::cases();
        $perihalOptions = Quotation::PERIHAL_OPTIONS;

        return view('quotations.index', compact('quotations', 'statuses', 'perihalOptions'));
    }

    public function create()
    {
        $this->authorize('create', Quotation::class);

        return view('quotations.create', $this->formOptions());
    }

    public function store(SaveQuotationRequest $request)
    {
        $this->authorize('create', Quotation::class);

        $quotation = $this->workflow->create($request->user(), $request->validated());

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', "Quotation {$quotation->no_quotation} berhasil dibuat.");
    }

    public function show(Request $request, Quotation $quotation)
    {
        $this->authorize('view', $quotation);

        $quotation->load([
            'creator',
            'sales',
            'approver',
            'versions.creator',
            'logs.user',
            'project',
        ]);

        $selectedVersionNo = (int) $request->query('version', 0);
        $activeVersion = $selectedVersionNo > 0
            ? $quotation->versions->firstWhere('version_no', $selectedVersionNo)
            : $quotation->versions->first();

        $activeVersion ??= $quotation->versions->first();

        $snapshot = $activeVersion?->snapshot ?? [];
        $pics = User::whereIn('role', ['Supervisor', 'supervisor', 'Staff', 'staff'])->orderBy('name')->get();
        $staffs = User::whereIn('role', ['Staff', 'staff'])
            ->with(['projects' => fn ($q) => $q->where('status_pekerjaan', '!=', 'Completed')
                ->select('projects.id', 'projects.name', 'projects.tgl_mulai', 'projects.tgl_jatuh_tempo_kontrak')])
            ->orderBy('name')
            ->get();

        return view('quotations.show', compact(
            'quotation',
            'activeVersion',
            'pics',
            'staffs'
        ));
    }

    public function edit(Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        if (! in_array($quotation->status, [QuotationStatus::DRAFT, QuotationStatus::DEAL], true)) {
            return redirect()
                ->route('quotations.show', $quotation)
                ->with('error', 'Quotation pada status ' . $quotation->status->label() . ' tidak dapat diubah.');
        }

        $quotation->load('latestVersion');

        return view('quotations.edit', array_merge(
            ['quotation' => $quotation],
            $this->formOptions()
        ));
    }

    public function update(SaveQuotationRequest $request, Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        try {
            $this->workflow->update($quotation, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', 'Quotation berhasil diperbarui.');
    }

    public function submit(Request $request, Quotation $quotation)
    {
        $this->authorize('submit', $quotation);

        try {
            $this->workflow->submitForApproval($quotation, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', 'Quotation diajukan ke Director untuk approval.');
    }

    public function approve(Request $request, Quotation $quotation)
    {
        $this->authorize('approve', $quotation);

        try {
            $this->workflow->approve($quotation, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', 'Quotation disetujui dan versi dikunci (status Deal).');
    }

    public function reject(Request $request, Quotation $quotation)
    {
        $this->authorize('reject', $quotation);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $this->workflow->reject($quotation, $request->user(), $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', 'Quotation dikembalikan ke Draft dengan alasan penolakan.');
    }

    public function closeLost(Request $request, Quotation $quotation)
    {
        $this->authorize('closeLost', $quotation);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $this->workflow->closeLost($quotation, $request->user(), $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', 'Quotation ditandai sebagai Closed Lost.');
    }

    public function convert(Request $request, Quotation $quotation)
    {
        $this->authorize('submit', $quotation); // Supervisor only

        $validated = $request->validate([
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'tgl_jatuh_tempo_kontrak' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'deadline_laporan' => ['required', 'date'],
            'pic_id' => ['required', 'exists:users,id'],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'tgl_jatuh_tempo_kontrak.required' => 'Jatuh tempo kontrak wajib diisi.',
            'tgl_jatuh_tempo_kontrak.after_or_equal' => 'Jatuh tempo kontrak tidak boleh sebelum tanggal mulai.',
            'deadline_laporan.required' => 'Deadline laporan wajib diisi.',
            'pic_id.required' => 'PIC Pelaksana wajib dipilih.',
            'staff_ids.required' => 'Pilih minimal 1 Staff yang ditugaskan.',
            'staff_ids.min' => 'Pilih minimal 1 Staff yang ditugaskan.',
        ]);

        try {
            $project = $this->conversionService->convert($quotation, $request->user(), $validated);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', "Quotation {$quotation->no_quotation} berhasil dikonversi menjadi Proyek {$project->kode}.");
    }

    public function downloadPdf(Quotation $quotation, ?QuotationVersion $version = null)
    {
        $this->authorize('downloadPdf', $quotation);

        $version ??= $quotation->latestVersion;
        abort_unless($version && $version->quotation_id === $quotation->id, 404);
        abort_unless($version->isLocked(), 403, 'PDF hanya dapat dicetak untuk versi quotation yang sudah dikunci (approved).');

        $quotation->load(['creator', 'sales', 'approver']);
        $safeNumber = str_replace(['/', '\\'], '-', $quotation->no_quotation);

        return Pdf::loadView('quotations.pdf', [
            'quotation' => $quotation,
            'version' => $version,
        ])->download("Quotation-{$safeNumber}-v{$version->version_no}.pdf");
    }

    private function formOptions(): array
    {
        return [
            'perihalOptions' => Quotation::PERIHAL_OPTIONS,
            'supervisors' => User::whereIn('role', ['Supervisor', 'supervisor'])->orderBy('name')->get(),
        ];
    }
}
