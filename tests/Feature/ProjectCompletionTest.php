<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EndUser;
use App\Models\FinalReport;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\TestEquipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotation_requires_scope_pic_staff_and_equipment(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $customer = Customer::create(['name' => 'PT Klien', 'address' => 'Jakarta']);
        $endUser = EndUser::create(['name' => 'Site A', 'location' => 'Bekasi']);

        $this->actingAs($supervisor)
            ->post(route('quotations.store'), [
                'judul' => 'Uji Wajib',
                'customer_id' => $customer->id,
                'end_user_id' => $endUser->id,
                'ppn_mode' => 'exclude',
                'tgl_mulai' => now()->toDateString(),
                'tgl_selesai' => now()->addDay()->toDateString(),
                'tgl_jatuh_tempo_kontrak' => now()->addDays(5)->toDateString(),
                'deadline_laporan' => now()->addDays(3)->toDateString(),
                'items' => [
                    ['deskripsi' => 'Item 1', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000, 'biaya_satuan' => 500],
                ],
            ])
            ->assertSessionHasErrors(['scope', 'pic_id', 'staff_ids', 'equipment_ids']);
    }

    public function test_assigned_staff_can_upload_final_report_and_supervisor_can_complete_project(): void
    {
        Storage::fake('local');

        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $staff = User::factory()->create(['role' => 'Staff']);
        $otherStaff = User::factory()->create(['role' => 'Staff']);
        $customer = Customer::create(['name' => 'PT Klien', 'address' => 'Jakarta']);
        $endUser = EndUser::create(['name' => 'Site A', 'location' => 'Bekasi']);
        $equipment = TestEquipment::create([
            'name' => 'Tester',
            'brand_model' => 'T-100',
            'unit_count' => 1,
            'serial_number' => 'SN-001',
            'status' => 'Sedang Dipinjam',
            'calibration_expiry' => now()->addYear()->toDateString(),
        ]);

        $quotation = Quotation::create([
            'no_quotation' => '001/TD/QT/XI/2026',
            'judul' => 'Proyek Uji',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'created_by' => $supervisor->id,
            'valid_until' => now()->addDays(30)->toDateString(),
            'status' => 'deal',
        ]);

        $project = Project::create([
            'quotation_id' => $quotation->id,
            'name' => 'Proyek Uji',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'pic_id' => $supervisor->id,
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDays(2)->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(5)->toDateString(),
            'deadline_laporan' => now()->addDays(3)->toDateString(),
            'status_pekerjaan' => 'On Progress',
        ]);
        $project->staff()->attach($staff->id);
        $project->equipments()->attach($equipment->id);

        // Staff yang tidak ditugaskan tidak boleh upload
        $this->actingAs($otherStaff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        // Role selain Staff (mis. Supervisor) tidak boleh upload
        $this->actingAs($supervisor)
            ->post(route('projects.final-reports.store', $project), [
                'file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        // Staff ditugaskan bisa upload dan download
        $this->actingAs($staff)
            ->post(route('projects.final-reports.store', $project), [
                'file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $report = FinalReport::firstOrFail();
        $this->assertEquals($project->id, $report->project_id);
        $this->assertEquals($staff->id, $report->user_id);
        Storage::disk('local')->assertExists($report->file_path);

        $this->actingAs($staff)
            ->get(route('projects.final-reports.download', [$project, $report]))
            ->assertOk();

        // Supervisor tidak bisa reject tanpa alasan
        $this->actingAs($supervisor)
            ->post(route('projects.final-reports.review', [$project, $report]), [
                'decision' => 'Rejected',
            ])
            ->assertSessionHasErrors('reject_reason');

        // Supervisor bisa approve final report
        $this->actingAs($supervisor)
            ->post(route('projects.final-reports.review', [$project, $report]), [
                'decision' => 'Approved',
            ])
            ->assertRedirect();

        $this->assertEquals('Approved', $report->fresh()->status);

        // Supervisor menandai proyek selesai -> alat uji kembali Tersedia
        $this->actingAs($supervisor)
            ->post(route('projects.complete', $project))
            ->assertRedirect();

        $this->assertEquals('Completed', $project->fresh()->status_pekerjaan);
        $this->assertEquals('Tersedia', $equipment->fresh()->status);

        // Beranda menampilkan kotak Proyek Berhasil dengan jumlah 1
        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PROYEK BERHASIL')
            ->assertSee('1 proyek telah selesai');
    }
}
