<?php

namespace App\Http\Controllers;

use App\Enums\QuotationStatus;
use App\Http\Requests\SaveQuotationRequest;
use App\Http\Requests\VerifyQuotationRequest;
use App\Models\Customer;
use App\Models\EndUser;
use App\Models\Quotation;
use App\Models\QuotationVerification;
use App\Models\QuotationVersion;
use App\Models\TestEquipment;
use App\Models\User;
use App\Services\EquipmentAvailabilityService;
use App\Services\ProjectConversionService;
use App\Services\QuotationWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuotationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly QuotationWorkflow $workflow,
        private readonly ProjectConversionService $conversionService,
        private readonly EquipmentAvailabilityService $availabilityService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Quotation::class);

        $query = Quotation::with(['customer', 'endUser', 'creator', 'latestVersion'])
            ->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('no_quotation', 'like', "%{$search}%")
                    ->orWhere('judul', 'like', "%{$search}%");
            });
        }

        $quotations = $query->paginate(10)->withQueryString();
        $statuses = QuotationStatus::cases();

        return view('quotations.index', compact('quotations', 'statuses'));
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
            'customer',
            'endUser',
            'creator',
            'approver',
            'versions.creator',
            'verifications.verifier',
            'logs.user',
            'project',
        ]);

        $selectedVersionNo = (int) $request->query('version', 0);
        $activeVersion = $selectedVersionNo > 0
            ? $quotation->versions->firstWhere('version_no', $selectedVersionNo)
            : $quotation->versions->first();

        $activeVersion ??= $quotation->versions->first();

        $snapshot = $activeVersion?->snapshot ?? [];
        $rencana = $snapshot['rencana'] ?? [];
        $pic = ! empty($rencana['pic_id']) ? User::find($rencana['pic_id']) : null;
        $staffMembers = ! empty($rencana['staff_ids']) ? User::whereIn('id', $rencana['staff_ids'])->get() : collect();
        $equipmentQuantities = $this->availabilityService->extractQuantities($rencana);
        $equipments = $equipmentQuantities !== []
            ? TestEquipment::whereIn('id', array_keys($equipmentQuantities))->get()
            : collect();

        $startDate = ! empty($rencana['tgl_mulai']) ? Carbon::parse($rencana['tgl_mulai']) : null;
        $endDate = ! empty($rencana['tgl_selesai']) ? Carbon::parse($rencana['tgl_selesai']) : $startDate;
        $equipmentCapacities = [];
        foreach ($equipments as $eq) {
            $summary = $this->availabilityService->capacitySummary($eq, $startDate, $endDate, $quotation->id);
            $summary['requested'] = $equipmentQuantities[$eq->id] ?? 1;
            $equipmentCapacities[$eq->id] = $summary;
        }

        return view('quotations.show', compact(
            'quotation',
            'activeVersion',
            'pic',
            'staffMembers',
            'equipments',
            'equipmentCapacities'
        ));
    }

    public function edit(Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        if (! in_array($quotation->status, [QuotationStatus::SCOPE, QuotationStatus::DRAFT, QuotationStatus::DEAL], true)) {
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

    public function verify(VerifyQuotationRequest $request, Quotation $quotation, string $jenis)
    {
        $ability = match ($jenis) {
            'alat' => 'verifyAlat',
            'biaya' => 'verifyBiaya',
            'pembayaran' => 'verifyPembayaran',
            default => abort(404),
        };

        $this->authorize($ability, $quotation);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store("quotations/{$quotation->id}/verifications", 'local');
        }

        try {
            $this->workflow->verify(
                $quotation,
                $request->user(),
                $jenis,
                $request->validated('decision'),
                $request->validated('catatan'),
                $filePath
            );
        } catch (DomainException $e) {
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }

            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', 'Verifikasi ' . ucfirst($jenis) . ' berhasil disimpan.');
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
        $this->authorize('convert', $quotation);

        try {
            $project = $this->conversionService->convert($quotation, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', "Quotation {$quotation->no_quotation} berhasil dikonversi menjadi Proyek PRJ-" . str_pad($project->id, 4, '0', STR_PAD_LEFT) . '.');
    }

    public function downloadVerificationFile(Quotation $quotation, QuotationVerification $verification)
    {
        $this->authorize('downloadFile', $quotation);

        abort_unless($verification->quotation_id === $quotation->id, 404);
        abort_unless($verification->file_path && Storage::disk('local')->exists($verification->file_path), 404);

        return Storage::disk('local')->download($verification->file_path);
    }

    public function downloadPdf(Quotation $quotation, ?QuotationVersion $version = null)
    {
        $this->authorize('downloadPdf', $quotation);

        $version ??= $quotation->latestVersion;
        abort_unless($version && $version->quotation_id === $quotation->id, 404);
        abort_unless($version->isLocked(), 403, 'PDF hanya dapat dicetak untuk versi quotation yang sudah dikunci (approved).');

        $quotation->load(['customer', 'endUser', 'creator', 'approver']);
        $safeNumber = str_replace(['/', '\\'], '-', $quotation->no_quotation);

        return Pdf::loadView('quotations.pdf', [
            'quotation' => $quotation,
            'version' => $version,
        ])->download("Quotation-{$safeNumber}-v{$version->version_no}.pdf");
    }

    private function formOptions(): array
    {
        return [
            'customers' => Customer::orderBy('name')->get(),
            'endUsers' => EndUser::orderBy('name')->get(),
            'pics' => User::whereIn('role', ['Supervisor', 'supervisor', 'Staff', 'staff'])->orderBy('name')->get(),
            'staffs' => User::whereIn('role', ['Staff', 'staff'])->orderBy('name')->get(),
            'equipments' => TestEquipment::orderBy('name')->get(),
        ];
    }
}
