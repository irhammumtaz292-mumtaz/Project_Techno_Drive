<?php

namespace Tests\Feature;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use App\Services\QuotationNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private User $director;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supervisor = User::factory()->create(['role' => 'Supervisor']);
        $this->director = User::factory()->create(['role' => 'Director']);
        $this->staff = User::factory()->create(['role' => 'Staff']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'perihal' => 'QTD',
            'company_code' => 'PTKLIEN',
            'initial_code' => 'SPV',
            'tanggal_surat' => '12/03/2026',
            'customer_name' => 'PT Klien Uji',
            'sales_id' => $this->supervisor->id,
            'end_user_name' => 'Site A Bekasi',
            'keterangan' => 'Penawaran pengujian motor listrik',
            'scope' => 'Pengujian getaran dan isolasi',
            'termin' => 'DP 50%, Pelunasan 50%',
            'asumsi' => 'Akses lokasi tersedia',
            'exclusion' => 'Akomodasi',
            'ppn_mode' => 'exclude',
            'pic_id' => $this->supervisor->id,
            'staff_ids' => [$this->staff->id],
            'alat_uji' => 'Oscilloscope Fluke 190 (1 unit)',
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
        $date = \Carbon\Carbon::create(2026, 12, 3);
        $n1 = $service->nextNumber('QTD', 'PTABC', 'SPV', $date);
        $n2 = $service->nextNumber('QTD', 'PTABC', 'SPV', $date);
        $n3 = $service->nextNumber('LTD', 'PTABC', 'SPV', $date);
        $n4 = $service->nextNumber('BATD', 'PTABC', 'SPV', $date);

        $this->assertNotEquals($n1, $n2);
        $this->assertSame('QTD/PTABC/SPV/2612-001', $n1);
        $this->assertSame('QTD/PTABC/SPV/2612-002', $n2);
        $this->assertSame('LTD/PTABC/SPV/2612-001', $n3);
        $this->assertSame('BATD/PTABC/SPV/2612-001', $n4);
    }

    public function test_perihal_options_tanggal_mm_dd_yyyy_sales_supervisor_and_keterangan_are_saved_and_displayed(): void
    {
        $this->actingAs($this->supervisor)
            ->get(route('quotations.create'))
            ->assertOk()
            ->assertSee('QTD : Quotation')
            ->assertSee('LTD : Letter')
            ->assertSee('BATD : Berita Acara')
            ->assertSee('MM/DD/YYYY');

        $payload = $this->validPayload([
            'perihal' => 'BATD',
            'company_code' => 'PERTAMINA',
            'initial_code' => 'AND',
            'tanggal_surat' => '12/03/2026',
            'sales_id' => $this->supervisor->id,
            'customer_name' => 'PT Pertamina',
            'end_user_name' => 'Kilang Balikpapan',
            'keterangan' => 'Berita acara uji selesai dilaksanakan',
        ]);

        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $payload)
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $this->assertSame('BATD/PERTAMINA/AND/2612-001', $quotation->no_quotation);
        $this->assertSame('BATD', $quotation->perihal);
        $this->assertSame('Berita Acara', $quotation->perihal_label);
        $this->assertSame('12/03/2026', $quotation->tanggal_surat?->format('m/d/Y'));
        $this->assertSame($this->supervisor->id, $quotation->sales_id);
        $this->assertSame($this->supervisor->name, $quotation->sales_name);
        $this->assertSame('PT Pertamina', $quotation->customer_name);
        $this->assertSame('Kilang Balikpapan', $quotation->end_user_name);
        $this->assertSame('Berita acara uji selesai dilaksanakan', $quotation->keterangan);

        $this->actingAs($this->supervisor)
            ->get(route('quotations.index'))
            ->assertOk()
            ->assertSee('BATD/PERTAMINA/AND/2612-001')
            ->assertSee('Berita Acara')
            ->assertSee('12/03/2026')
            ->assertSee($this->supervisor->name)
            ->assertSee('PT Pertamina')
            ->assertSee('Kilang Balikpapan');

        $this->actingAs($this->supervisor)
            ->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertSee('BATD/PERTAMINA/AND/2612-001')
            ->assertSee('BATD : Berita Acara')
            ->assertSee('12/03/2026')
            ->assertSee($this->supervisor->name)
            ->assertSee('Berita acara uji selesai dilaksanakan');

        $this->actingAs($this->supervisor)
            ->get(route('quotations.edit', $quotation))
            ->assertOk()
            ->assertSee('BATD/PERTAMINA/AND/2612-001');
    }

    public function test_sales_must_be_supervisor_and_tanggal_must_be_valid_mm_dd_yyyy(): void
    {
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload([
                'perihal' => 'INVALID',
                'sales_id' => $this->staff->id,
                'tanggal_surat' => '31/12/2026',
            ]))
            ->assertSessionHasErrors(['perihal', 'sales_id', 'tanggal_surat']);
    }

    public function test_updating_unlocked_draft_updates_nomor_surat_segments_preserving_sequence(): void
    {
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $this->assertSame('QTD/PTKLIEN/SPV/2612-001', $quotation->no_quotation);

        $this->actingAs($this->supervisor)
            ->put(route('quotations.update', $quotation), $this->validPayload([
                'company_code' => 'PTBARU',
                'initial_code' => 'DIR',
                'tanggal_surat' => '12/15/2026',
            ]))
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertSame('QTD/PTBARU/DIR/2612-001', $quotation->no_quotation);
    }

    public function test_full_valid_workflow_to_deal_and_locked_pdf(): void
    {
        // 1. Supervisor creates quotation -> directly Draft without verification panel
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $this->assertEquals(QuotationStatus::DRAFT, $quotation->status);

        $this->actingAs($this->supervisor)
            ->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertDontSee('Panel Verifikasi');

        // PDF blocked before locked
        $this->actingAs($this->supervisor)
            ->get(route('quotations.pdf', $quotation))
            ->assertForbidden();

        // 2. Supervisor submits for approval
        $this->actingAs($this->supervisor)
            ->post(route('quotations.submit', $quotation))
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::MENUNGGU_APPROVAL, $quotation->status);

        // 3. Director approves -> Deal + locked version + PDF allowed
        $this->actingAs($this->director)
            ->post(route('quotations.approve', $quotation))
            ->assertRedirect(route('quotations.show', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::DEAL, $quotation->status);
        $this->assertNotNull($quotation->latestVersion->locked_at);

        $this->actingAs($this->supervisor)
            ->get(route('quotations.pdf', $quotation))
            ->assertOk();

        $this->actingAs($this->staff)
            ->get(route('quotations.pdf', $quotation))
            ->assertForbidden();
    }

    public function test_creator_cannot_approve_own_quotation(): void
    {
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $directorCreator = User::factory()->create(['role' => 'Director']);
        $quotation->update(['created_by' => $directorCreator->id, 'status' => QuotationStatus::MENUNGGU_APPROVAL]);

        $this->actingAs($directorCreator)
            ->post(route('quotations.approve', $quotation))
            ->assertForbidden();
    }

    public function test_updating_deal_quotation_creates_new_draft_version_for_reapproval(): void
    {
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $this->validPayload())
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();

        $this->actingAs($this->supervisor)->post(route('quotations.submit', $quotation));
        $this->actingAs($this->director)->post(route('quotations.approve', $quotation));

        $quotation->refresh();
        $this->assertEquals(QuotationStatus::DEAL, $quotation->status);
        $this->assertEquals(1, $quotation->latestVersion->version_no);

        // Supervisor revises price -> creates unlocked v2 in DRAFT status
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
        $this->assertEquals(QuotationStatus::DRAFT, $quotation->status);
        $this->assertEquals(2, $quotation->latestVersion->version_no);
        $this->assertNull($quotation->latestVersion->locked_at);
    }

    public function test_submit_blocked_when_margin_below_minimum(): void
    {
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

        $this->actingAs($this->supervisor)
            ->post(route('quotations.submit', $quotation))
            ->assertSessionHas('error');
    }

    public function test_deeply_negative_and_extreme_margin_percent_is_stored_safely(): void
    {
        $payload = $this->validPayload([
            'items' => [
                [
                    'deskripsi' => 'Item Uji Margin Minus',
                    'qty' => 5,
                    'satuan' => 'lot',
                    'harga_satuan' => 9,
                    'biaya_satuan' => 10000,
                ],
            ],
        ]);

        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $payload)
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $this->assertEquals(-111011.11, (float) $quotation->latestVersion->margin_percent);
    }
}
