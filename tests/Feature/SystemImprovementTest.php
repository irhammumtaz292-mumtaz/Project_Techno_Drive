<?php

namespace Tests\Feature;

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\EndUser;
use App\Models\FinalReport;
use App\Models\Project;
use App\Models\TestEquipment;
use App\Models\User;
use App\Services\EquipmentAvailabilityService;
use App\Services\ProjectConversionService;
use App\Services\QuotationWorkflow;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemImprovementTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private User $director;
    private User $logistics;
    private User $finance;
    private User $staff;
    private Customer $customer;
    private EndUser $endUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supervisor = User::factory()->create(['role' => 'Supervisor']);
        $this->director = User::factory()->create(['role' => 'Director']);
        $this->logistics = User::factory()->create(['role' => 'Logistics']);
        $this->finance = User::factory()->create(['role' => 'Finance']);
        $this->staff = User::factory()->create(['role' => 'Staff']);
        $this->customer = Customer::create(['name' => 'PT Uji Sistem']);
        $this->endUser = EndUser::create(['name' => 'Plant Utama']);
    }

    private function makeEquipment(int $units = 10, string $status = 'Tersedia', ?string $expiry = null): TestEquipment
    {
        return TestEquipment::create([
            'name' => 'Ultrasonic Thickness Gauge',
            'brand_model' => 'Olympus 38DL',
            'unit_count' => $units,
            'serial_number' => 'UTG-' . uniqid(),
            'status' => $status,
            'calibration_expiry' => $expiry ?? now()->addYear()->toDateString(),
        ]);
    }

    private function createAndConvert(TestEquipment $eq, int $qty, string $start, string $end, bool $convert = true): array
    {
        $workflow = app(QuotationWorkflow::class);
        $converter = app(ProjectConversionService::class);

        $q = $workflow->create($this->supervisor, [
            'judul' => "Proyek {$start}..{$end}",
            'customer_id' => $this->customer->id,
            'end_user_id' => $this->endUser->id,
            'ppn_mode' => 'exclude',
            'scope' => 'Pengujian UT',
            'pic_id' => $this->supervisor->id,
            'staff_ids' => [$this->staff->id],
            'equipment_ids' => [$eq->id],
            'equipment_qty' => [$eq->id => $qty],
            'tgl_mulai' => $start,
            'tgl_selesai' => $end,
            'tgl_jatuh_tempo_kontrak' => Carbon::parse($end)->addDays(5)->toDateString(),
            'deadline_laporan' => Carbon::parse($end)->addDays(3)->toDateString(),
            'items' => [
                ['deskripsi' => 'Jasa UT', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 10000000, 'biaya_satuan' => 4000000],
            ],
        ]);

        $workflow->verify($q, $this->logistics, 'alat', 'verified');
        $workflow->verify($q, $this->finance, 'biaya', 'verified');
        $workflow->verify($q, $this->finance, 'pembayaran', 'verified', null, 'dummy/bukti.pdf');
        $workflow->submitForApproval($q, $this->supervisor);
        $workflow->approve($q, $this->director);

        $project = $convert ? $converter->convert($q, $this->supervisor) : null;

        return [$q->fresh(), $project];
    }

    public function test_schedule_overlap_non_overlap_and_partial_release(): void
    {
        $eq = $this->makeEquipment(10);
        $service = app(EquipmentAvailabilityService::class);

        // Project A: hari 1-10, 4 unit
        [, $pA] = $this->createAndConvert($eq, 4, '2026-12-01', '2026-12-10');
        // Project B: hari 1-10, 6 unit -> total 10 unit pada 1-10 (penuh)
        [, $pB] = $this->createAndConvert($eq, 6, '2026-12-01', '2026-12-10');
        // Project C: hari 11-20, 10 unit -> non-overlap, harus diizinkan meski status global Sedang Dipinjam!
        $this->assertSame('Sedang Dipinjam', $eq->fresh()->status);
        [, $pC] = $this->createAndConvert($eq, 10, '2026-12-11', '2026-12-20');

        $this->assertSame(0, $service->capacitySummary($eq, Carbon::parse('2026-12-05'), Carbon::parse('2026-12-08'))['available']);

        // Project D: hari 5-8, 1 unit -> harus ditolak
        $this->expectException(DomainException::class);
        $service->assertAvailableForSchedule(
            [$eq->id => 1],
            Carbon::parse('2026-12-05'),
            Carbon::parse('2026-12-08')
        );
    }

    public function test_partial_release_keeps_other_projects_allocations(): void
    {
        Storage::fake('local');
        $eq = $this->makeEquipment(10);
        $service = app(EquipmentAvailabilityService::class);

        [, $pA] = $this->createAndConvert($eq, 4, '2026-12-01', '2026-12-10');
        [, $pB] = $this->createAndConvert($eq, 3, '2026-12-01', '2026-12-10');
        [, $pC] = $this->createAndConvert($eq, 2, '2026-12-01', '2026-12-10');

        $this->assertSame(1, $eq->fresh()->availableUnits());

        // Staff upload & Supervisor approve untuk Project A -> hanya 4 unit Project A yang lepas
        $this->actingAs($this->staff)
            ->post(route('projects.final-reports.store', $pA), [
                'file' => UploadedFile::fake()->create('report-a.pdf', 100, 'application/pdf'),
            ])->assertRedirect();

        $reportA = FinalReport::where('project_id', $pA->id)->firstOrFail();

        $this->actingAs($this->supervisor)
            ->post(route('projects.final-reports.review', [$pA, $reportA]), [
                'decision' => 'Approved',
            ])->assertRedirect();

        $this->assertSame('Completed', $pA->fresh()->status_pekerjaan);
        $this->assertSame('On Progress', $pB->fresh()->status_pekerjaan);
        $this->assertSame('On Progress', $pC->fresh()->status_pekerjaan);
        $this->assertSame(5, $eq->fresh()->availableUnits());
        $this->assertSame(5, $service->activeProjectUnits($eq->id));
    }

    public function test_repair_status_and_expired_calibration_block_allocation(): void
    {
        $service = app(EquipmentAvailabilityService::class);

        $broken = $this->makeEquipment(5, 'Perbaikan');
        try {
            $service->assertAvailableForSchedule([$broken->id => 1], Carbon::parse('2026-12-01'), Carbon::parse('2026-12-05'));
            $this->fail('Alat berstatus Perbaikan seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Perbaikan', $e->getMessage());
        }

        $expired = $this->makeEquipment(5, 'Tersedia', '2026-12-03');
        $this->expectException(DomainException::class);
        $service->assertAvailableForSchedule([$expired->id => 1], Carbon::parse('2026-12-01'), Carbon::parse('2026-12-05'));
    }

    public function test_draft_does_not_lock_capacity_but_deal_reserves_and_conversion_is_idempotent(): void
    {
        $eq = $this->makeEquipment(2);
        $workflow = app(QuotationWorkflow::class);
        $converter = app(ProjectConversionService::class);

        // Quotation 1 masih SCOPE/DRAFT (belum deal) -> tidak mengunci kapasitas
        $qDraft = $workflow->create($this->supervisor, [
            'judul' => 'Draft Q',
            'customer_id' => $this->customer->id,
            'end_user_id' => $this->endUser->id,
            'ppn_mode' => 'exclude',
            'scope' => 'Scope',
            'pic_id' => $this->supervisor->id,
            'staff_ids' => [$this->staff->id],
            'equipment_ids' => [$eq->id],
            'equipment_qty' => [$eq->id => 2],
            'tgl_mulai' => '2026-12-01',
            'tgl_selesai' => '2026-12-05',
            'tgl_jatuh_tempo_kontrak' => '2026-12-10',
            'deadline_laporan' => '2026-12-08',
            'items' => [['deskripsi' => 'Item', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000000, 'biaya_satuan' => 500000]],
        ]);
        $workflow->verify($qDraft, $this->logistics, 'alat', 'verified');
        $workflow->verify($qDraft, $this->finance, 'biaya', 'verified');
        $workflow->verify($qDraft, $this->finance, 'pembayaran', 'verified', null, 'dummy/b.pdf');
        $this->assertSame(QuotationStatus::DRAFT, $qDraft->fresh()->status);

        // Quotation 2 bisa deal dengan 2 unit pada jadwal sama karena qDraft belum deal
        [$qDeal, ] = $this->createAndConvert($eq, 2, '2026-12-01', '2026-12-05', convert: false);

        // Sekarang qDeal mereservasi 2 unit -> qDeal2 tidak bisa verifikasi alat pada jadwal sama
        $service = app(EquipmentAvailabilityService::class);
        $this->assertSame(0, $service->capacitySummary($eq, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-05'))['available']);

        // Konversi berulang pada qDeal mengembalikan Project yang sama (idempotent) dan tidak double count
        $p1 = $converter->convert($qDeal, $this->supervisor);
        $p2 = $converter->convert($qDeal->fresh(), $this->supervisor);
        $this->assertSame($p1->id, $p2->id);
        $this->assertSame(1, Project::where('quotation_id', $qDeal->id)->count());
        $this->assertSame(2, $service->capacitySummary($eq, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-05'))['allocated']);
    }

    public function test_conversion_rejects_non_staff_in_staff_list(): void
    {
        $eq = $this->makeEquipment(2);
        $workflow = app(QuotationWorkflow::class);
        $converter = app(ProjectConversionService::class);

        $q = $workflow->create($this->supervisor, [
            'judul' => 'Invalid Staff List',
            'customer_id' => $this->customer->id,
            'end_user_id' => $this->endUser->id,
            'ppn_mode' => 'exclude',
            'scope' => 'Scope',
            'pic_id' => $this->supervisor->id,
            'staff_ids' => [$this->staff->id, $this->director->id],
            'equipment_ids' => [$eq->id],
            'equipment_qty' => [$eq->id => 1],
            'tgl_mulai' => '2026-12-01',
            'tgl_selesai' => '2026-12-05',
            'tgl_jatuh_tempo_kontrak' => '2026-12-10',
            'deadline_laporan' => '2026-12-08',
            'items' => [['deskripsi' => 'Item', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000000, 'biaya_satuan' => 500000]],
        ]);
        $workflow->verify($q, $this->logistics, 'alat', 'verified');
        $workflow->verify($q, $this->finance, 'biaya', 'verified');
        $workflow->verify($q, $this->finance, 'pembayaran', 'verified', null, 'dummy/b.pdf');
        $workflow->submitForApproval($q, $this->supervisor);
        $workflow->approve($q, $this->director);

        $this->expectException(DomainException::class);
        $converter->convert($q, $this->supervisor);
    }

    public function test_final_report_rejection_keeps_on_progress_and_blocks_re_review_and_upload_after_complete(): void
    {
        Storage::fake('local');
        $eq = $this->makeEquipment(2);
        [, $project] = $this->createAndConvert($eq, 2, '2026-12-01', '2026-12-05');

        // Upload #1 -> Rejected -> tetap On Progress & alat tetap teralokasi
        $this->actingAs($this->staff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => UploadedFile::fake()->create('v1.pdf', 100, 'application/pdf'),
            ])->assertRedirect();

        $r1 = FinalReport::where('project_id', $project->id)->firstOrFail();

        // Non-Supervisor tidak boleh review
        $this->actingAs($this->director)
            ->post(route('projects.final-reports.review', [$project, $r1]), ['decision' => 'Approved'])
            ->assertForbidden();

        $this->actingAs($this->supervisor)
            ->post(route('projects.final-reports.review', [$project, $r1]), [
                'decision' => 'Rejected',
                'reject_reason' => 'Lampiran kurang lengkap',
            ])->assertRedirect();

        $this->assertSame('Rejected', $r1->fresh()->status);
        $this->assertSame('On Progress', $project->fresh()->status_pekerjaan);
        $this->assertSame(0, $eq->fresh()->availableUnits());

        // Review ulang laporan yang sudah Rejected harus ditolak
        $this->actingAs($this->supervisor)
            ->post(route('projects.final-reports.review', [$project, $r1]), ['decision' => 'Approved'])
            ->assertSessionHas('error');

        // Staff upload revisi v2 -> Approved -> proyek Completed & alat dilepaskan
        $this->actingAs($this->staff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => UploadedFile::fake()->create('v2.pdf', 100, 'application/pdf'),
            ])->assertRedirect();

        $r2 = FinalReport::where('project_id', $project->id)->latest('id')->firstOrFail();
        $this->actingAs($this->supervisor)
            ->post(route('projects.final-reports.review', [$project, $r2]), ['decision' => 'Approved'])
            ->assertRedirect();

        $this->assertSame('Completed', $project->fresh()->status_pekerjaan);
        $this->assertSame(2, $eq->fresh()->availableUnits());

        // Upload baru pada proyek Completed harus ditolak
        $this->actingAs($this->staff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => UploadedFile::fake()->create('v3.pdf', 100, 'application/pdf'),
            ])->assertSessionHas('error');
        $this->assertSame(2, FinalReport::where('project_id', $project->id)->count());
    }
}
