<?php

namespace Tests\Feature;

use App\Models\ProjectTitle;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterProjectTitleAndQuotationInputTest extends TestCase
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

    public function test_supervisor_can_crud_project_titles_with_duplicate_and_price_validation(): void
    {
        // Staff & Director cannot access Master Project Title
        $this->actingAs($this->staff)->get(route('project-titles.index'))->assertForbidden();
        $this->actingAs($this->director)->get(route('project-titles.index'))->assertForbidden();

        // Supervisor creates Project Title with thousand-separated price
        $this->actingAs($this->supervisor)
            ->post(route('project-titles.store'), [
                'name' => 'Vibration Analysis Motor',
                'price' => '2.500.000',
            ])
            ->assertRedirect(route('project-titles.index'));

        $pt = ProjectTitle::firstOrFail();
        $this->assertSame('Vibration Analysis Motor', $pt->name);
        $this->assertEquals(2500000.0, (float) $pt->price);

        // Duplicate name (case-insensitive) is rejected
        $this->actingAs($this->supervisor)
            ->post(route('project-titles.store'), [
                'name' => 'vibration analysis motor',
                'price' => '3000000',
            ])
            ->assertSessionHasErrors('name');

        // Negative or non-numeric price is rejected
        $this->actingAs($this->supervisor)
            ->post(route('project-titles.store'), [
                'name' => 'Thermography Panel',
                'price' => '-500',
            ])
            ->assertSessionHasErrors('price');

        // Edit updates name and price
        $this->actingAs($this->supervisor)
            ->put(route('project-titles.update', $pt), [
                'name' => 'Vibration Analysis Pompa',
                'price' => '3.750.000',
            ])
            ->assertRedirect(route('project-titles.index'));

        $pt->refresh();
        $this->assertSame('Vibration Analysis Pompa', $pt->name);
        $this->assertEquals(3750000.0, (float) $pt->price);

        // Quotation create page syncs updated Master Data into dropdown & removes main judul input
        $this->actingAs($this->supervisor)
            ->get(route('quotations.create'))
            ->assertOk()
            ->assertSee('Vibration Analysis Pompa')
            ->assertDontSee('name="judul"', false);

        // Delete removes record
        $this->actingAs($this->supervisor)
            ->delete(route('project-titles.destroy', $pt))
            ->assertRedirect(route('project-titles.index'));

        $this->assertDatabaseCount('project_titles', 0);
    }

    public function test_quotation_validates_integer_qty_and_saves_formatted_prices_accurately(): void
    {
        $pt = ProjectTitle::create([
            'name' => 'Laser Alignment Shaft',
            'price' => 1500000,
        ]);

        $basePayload = [
            'perihal' => 'QTD',
            'company_code' => 'PTUJI',
            'initial_code' => 'SPV',
            'tanggal_surat' => '12/04/2026',
            'customer_name' => 'PT Klien Uji',
            'sales_id' => $this->supervisor->id,
            'end_user_name' => 'Plant Cilegon',
            'ppn_mode' => 'include_11',
            'items' => [
                [
                    'project_title_id' => $pt->id,
                    'deskripsi' => $pt->name,
                    'qty' => '2.5',
                    'satuan' => 'lot',
                    'harga_satuan' => '1.500.000',
                    'biaya_satuan' => '500.000',
                ],
            ],
        ];

        // Decimal quantity must fail validation
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $basePayload)
            ->assertSessionHasErrors('items.0.qty');

        // Zero quantity must fail validation
        $basePayload['items'][0]['qty'] = '0';
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $basePayload)
            ->assertSessionHasErrors('items.0.qty');

        // Valid integer quantity + thousand-separated prices must succeed & compute accurately
        $basePayload['items'][0]['qty'] = '3';
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $basePayload)
            ->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $version = $quotation->latestVersion;

        // 3 * 1.500.000 = 4.500.000; include 11% PPN => 4.995.000
        // Cost = 3 * 500.000 = 1.500.000; margin = (4.5M - 1.5M) / 4.5M = 66.67%
        $this->assertSame('Laser Alignment Shaft', $quotation->judul);
        $this->assertEquals(4995000.0, (float) $quotation->total);
        $this->assertEquals(66.67, (float) $version->margin_percent);
        $this->assertSame(3, $version->snapshot['items'][0]['qty']);
        $this->assertSame($pt->id, $version->snapshot['items'][0]['project_title_id']);
        $this->assertEquals(1500000.0, (float) $version->snapshot['items'][0]['harga_satuan']);
        $this->assertEquals(500000.0, (float) $version->snapshot['items'][0]['biaya_satuan']);

        // Edit page loads saved project_title_id & integer qty
        $this->actingAs($this->supervisor)
            ->get(route('quotations.edit', $quotation))
            ->assertOk()
            ->assertSee('Laser Alignment Shaft');

        // Excessive qty/total beyond DECIMAL(15,2) must be rejected cleanly by validation
        $overflowPayload = $basePayload;
        $overflowPayload['items'][0]['qty'] = '221732488888';
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $overflowPayload)
            ->assertSessionHasErrors('items.0.qty');

        $totalOverflowPayload = $basePayload;
        $totalOverflowPayload['items'][0]['qty'] = '10000';
        $totalOverflowPayload['items'][0]['harga_satuan'] = '5000000000000';
        $this->actingAs($this->supervisor)
            ->post(route('quotations.store'), $totalOverflowPayload)
            ->assertSessionHasErrors('items');
    }

    public function test_staff_can_be_created_without_password_and_project_completes_only_after_approved_report(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        // 1. Add user form has no password field and POST /staffs works without password
        $this->actingAs($this->supervisor)
            ->get(route('staffs.create'))
            ->assertOk()
            ->assertDontSee('name="password"', false);

        $this->actingAs($this->supervisor)
            ->post(route('staffs.store'), [
                'name' => 'Teknisi Baru',
                'email' => 'teknisi.baru@example.com',
                'role' => 'Staff',
            ])
            ->assertRedirect(route('staffs.index'));

        $newStaff = User::where('email', 'teknisi.baru@example.com')->firstOrFail();
        $this->assertNull($newStaff->password);

        // 2. Quotation create Master Services link opens in same tab
        $this->actingAs($this->supervisor)
            ->get(route('quotations.create'))
            ->assertOk()
            ->assertSee('Master Services')
            ->assertDontSee('target="_blank"', false);

        // 3. Project cannot be completed until Final Report is Approved
        $qt = Quotation::create([
            'no_quotation' => 'QTD/PTUJI/SPV/2612-099',
            'judul' => 'Uji Approval',
            'customer_name' => 'PT Uji',
            'end_user_name' => 'Site X',
            'created_by' => $this->supervisor->id,
            'valid_until' => now()->addDays(30)->toDateString(),
            'status' => 'deal',
        ]);
        $project = \App\Models\Project::create([
            'quotation_id' => $qt->id,
            'name' => 'Uji Approval',
            'customer_name' => 'PT Uji',
            'end_user_name' => 'Site X',
            'tgl_mulai' => now()->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(10)->toDateString(),
            'deadline_laporan' => now()->addDays(5)->toDateString(),
            'status_pekerjaan' => 'On Progress',
        ]);
        $project->staff()->attach($newStaff->id);

        $this->actingAs($this->supervisor)
            ->post(route('projects.complete', $project))
            ->assertSessionHas('error');
        $this->assertSame('On Progress', $project->fresh()->status_pekerjaan);

        // Upload Pending report -> still cannot complete manually
        $this->actingAs($newStaff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => \Illuminate\Http\UploadedFile::fake()->create('pending.pdf', 50, 'application/pdf'),
            ])->assertRedirect();

        $pendingReport = \App\Models\FinalReport::where('project_id', $project->id)->firstOrFail();

        $this->actingAs($this->supervisor)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('td-btn-approve')
            ->assertSee('td-btn-reject')
            ->assertSee('disabled', false);

        $this->actingAs($this->supervisor)
            ->post(route('projects.complete', $project))
            ->assertSessionHas('error');
        $this->assertSame('On Progress', $project->fresh()->status_pekerjaan);

        // Reject keeps project On Progress
        $this->actingAs($this->supervisor)
            ->post(route('projects.final-reports.review', [$project, $pendingReport]), [
                'decision' => 'Rejected',
                'reject_reason' => 'Perlu perbaikan',
            ])->assertRedirect();
        $this->assertSame('On Progress', $project->fresh()->status_pekerjaan);

        // Upload new report & Approve -> auto-completes project
        $this->actingAs($newStaff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => \Illuminate\Http\UploadedFile::fake()->create('approved.pdf', 50, 'application/pdf'),
            ])->assertRedirect();

        $secondReport = \App\Models\FinalReport::where('project_id', $project->id)->latest('id')->firstOrFail();

        $this->actingAs($this->supervisor)
            ->post(route('projects.final-reports.review', [$project, $secondReport]), [
                'decision' => 'Approved',
            ])->assertRedirect();

        $this->assertSame('Approved', $secondReport->fresh()->status);
        $this->assertSame('Completed', $project->fresh()->status_pekerjaan);
    }
}
