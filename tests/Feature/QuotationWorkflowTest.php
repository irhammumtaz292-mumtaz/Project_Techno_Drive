<?php

namespace Tests\Feature;

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\EndUser;
use App\Models\Quotation;
use App\Models\TestEquipment;
use App\Models\User;
use App\Services\QuotationNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private User $director;
    private User $logistics;
    private User $finance;
    private User $staff;
    private Customer $customer;
    private EndUser $endUser;
    private TestEquipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supervisor = User::factory()->create(['role' => 'Supervisor']);
        $this->director = User::factory()->create(['role' => 'Director']);
        $this->logistics = User::factory()->create(['role' => 'Logistics']);
        $this->finance = User::factory()->create(['role' => 'Finance']);
        $this->staff = User::factory()->create(['role' => 'Staff']);

        $this->customer = Customer::create(['name' => 'PT Klien Uji', 'address' => 'Jakarta']);
        $this->endUser = EndUser::create(['name' => 'Site A', 'location' => 'Bekasi']);
        $this->equipment = TestEquipment::create([
            'name' => 'Oscilloscope',
            'brand_model' => 'Fluke 190',
            'unit_count' => 1,
            'serial_number' => 'FLK-001',
            'status' => 'Tersedia',
            'calibration_expiry' => now()->addYear()->toDateString(),
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Pengujian Motor Listrik',
            'customer_id' => $this->customer->id,
            'end_user_id' => $this->endUser->id,
            'valid_until' => now()->addDays(30)->toDateString(),
            'scope' => 'Pengujian getaran dan isolasi',
            'termin' => 'DP 50%, Pelunasan 50%',
            'asumsi' => 'Akses lokasi tersedia',
            'exclusion' => 'Akomodasi',
            'ppn_mode' => 'exclude',
            'pic_id' => $this->supervisor->id,
            'staff_ids' => [$this->staff->id],
            'equipment_ids' => [$this->equipment->id],
            'tgl_mulai' => now()->addDays(5)->toDateString(),
            'tgl_selesai' => now()->addDays(7)->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(15)->toDateString(),
            'deadline_laporan' => now()->addDays(10)->toDateString(),
            'items' => [
                [
                    'deskripsi' => 'Jasa Pengujian',
                    'qty' => 2,
                    'satuan' => 'unit',
                    'harga_satuan' => 5000000,
                    'biaya_satuan' => 3000000, // margin 40%
                ],
            ],
        ], $overrides);
    }

    public function test_staff_is_denied_access_to_quotation_routes(): void
    {
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();

        $this->actingAs($this->staff)->get(route('quotations.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('quotations.create'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('quotations.show', $quotation))->assertForbidden();
        $this->actingAs($this->staff)->post(route('quotations.store'), $this->validPayload())->assertForbidden();
    }

    public function test_quotation_number_is_unique_and_sequential(): void
    {
        $service = app(QuotationNumberService::class);
        $n1 = $service->nextNumber();
        $n2 = $service->nextNumber();

        $this->assertNotEquals($n1, $n2);
        $this->assertMatchesRegularExpression('/^001\/TD\/QT\/[IVX]+\/\d{4}$/', $n1);
        $this->assertMatchesRegularExpression('/^002\/TD\/QT\/[IVX]+\/\d{4}$/', $n2);
    }

    public function test_full_valid_workflow_to_deal_and_locked_pdf(): void
    {
        Storage::fake('local');

        // 1. Supervisor creates quotation
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $this->assertEquals(QuotationStatus::SCOPE, $quotation->status);

        // Cannot submit before all 3 verifications
        $this->actingAs($this->supervisor)
            ->post(route('quotations.submit', $quotation))
            ->assertSessionHas('error');

        // 2. Logistics verifies alat
        $this->actingAs($this->logistics)
            ->post(route('quotations.verify', [$quotation, 'alat']), ['decision' => 'verified'])
            ->assertRedirect(route('quotations.show', $quotation));

        // 3. Finance verifies biaya & pembayaran (with private proof)
        $this->actingAs($this->finance)
            ->post(route('quotations.verify', [$quotation, 'biaya']), ['decision' => 'verified'])
            ->assertRedirect(route('quotations.show', $quotation));

        $this->actingAs($this->finance)
            ->post(route('quotations.verify', [$quotation, 'pembayaran']), [
                'decision' => 'verified',
                'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::DRAFT, $quotation->status);

        // PDF blocked before locked
        $this->actingAs($this->supervisor)
            ->get(route('quotations.pdf', $quotation))
            ->assertForbidden();

        // 4. Supervisor submits for approval
        $this->actingAs($this->supervisor)
            ->post(route('quotations.submit', $quotation))
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::MENUNGGU_APPROVAL, $quotation->status);

        // 5. Director approves -> Deal + locked version + PDF allowed
        $this->actingAs($this->director)
            ->post(route('quotations.approve', $quotation))
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::DEAL, $quotation->status);
        $this->assertNotNull($quotation->latestVersion->locked_at);

        $this->actingAs($this->supervisor)
            ->get(route('quotations.pdf', $quotation))
            ->assertOk();

        // Private file download: authorized vs unauthorized (Staff)
        $paymentVer = $quotation->verifications()->where('jenis', 'pembayaran')->firstOrFail();
        $this->actingAs($this->finance)
            ->get(route('quotations.verifications.download', [$quotation, $paymentVer]))
            ->assertOk();

        $this->actingAs($this->staff)
            ->get(route('quotations.verifications.download', [$quotation, $paymentVer]))
            ->assertForbidden();
    }

    public function test_creator_cannot_verify_or_approve_own_quotation(): void
    {
        $logisticsCreator = User::factory()->create(['role' => 'Logistics']);

        // Create quotation directly owned by logisticsCreator to test server-side guard
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $quotation->update(['created_by' => $logisticsCreator->id]);

        $this->actingAs($logisticsCreator)
            ->post(route('quotations.verify', [$quotation, 'alat']), ['decision' => 'verified'])
            ->assertForbidden();

        $directorCreator = User::factory()->create(['role' => 'Director']);
        $quotation->update(['created_by' => $directorCreator->id, 'status' => QuotationStatus::MENUNGGU_APPROVAL]);

        $this->actingAs($directorCreator)
            ->post(route('quotations.approve', $quotation))
            ->assertForbidden();
    }

    public function test_updating_items_and_schedule_resets_affected_verifications_and_creates_new_version_on_deal(): void
    {
        Storage::fake('local');

        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();

        $this->actingAs($this->logistics)
            ->post(route('quotations.verify', [$quotation, 'alat']), ['decision' => 'verified']);
        $this->actingAs($this->finance)
            ->post(route('quotations.verify', [$quotation, 'biaya']), ['decision' => 'verified']);
        $this->actingAs($this->finance)
            ->post(route('quotations.verify', [$quotation, 'pembayaran']), [
                'decision' => 'verified',
                'file' => UploadedFile::fake()->create('dp.pdf', 50, 'application/pdf'),
            ]);
        $this->actingAs($this->supervisor)->post(route('quotations.submit', $quotation));
        $this->actingAs($this->director)->post(route('quotations.approve', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::DEAL, $quotation->status);
        $this->assertEquals(1, $quotation->latestVersion->version_no);

        // Supervisor revises price (biaya & pembayaran should reset; alat stays verified)
        $revised = $this->validPayload([
            'items' => [
                [
                    'deskripsi' => 'Jasa Pengujian Revisi',
                    'qty' => 2,
                    'satuan' => 'unit',
                    'harga_satuan' => 6000000,
                    'biaya_satuan' => 3000000,
                ],
            ],
        ]);

        $this->actingAs($this->supervisor)
            ->put(route('quotations.update', $quotation), $revised)
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::SCOPE, $quotation->status);
        $this->assertEquals(2, $quotation->latestVersion->version_no);
        $this->assertNull($quotation->latestVersion->locked_at);
        $this->assertEquals('verified', $quotation->verificationFor('alat')->status);
        $this->assertEquals('pending', $quotation->verificationFor('biaya')->status);
        $this->assertEquals('pending', $quotation->verificationFor('pembayaran')->status);
    }

    public function test_submit_blocked_when_margin_below_minimum(): void
    {
        Storage::fake('local');

        // Margin 5% (below 10% config)
        $lowMarginPayload = $this->validPayload([
            'items' => [
                [
                    'deskripsi' => 'Margin Rendah',
                    'qty' => 1,
                    'satuan' => 'lot',
                    'harga_satuan' => 1000000,
                    'biaya_satuan' => 950000,
                ],
            ],
        ]);

        $this->actingAs($this->supervisor)->post(route('quotations.store'), $lowMarginPayload);
        $quotation = Quotation::firstOrFail();

        $this->actingAs($this->finance)
            ->post(route('quotations.verify', [$quotation, 'biaya']), ['decision' => 'verified'])
            ->assertSessionHas('error');
    }
}
