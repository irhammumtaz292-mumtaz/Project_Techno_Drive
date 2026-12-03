<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use App\Services\ProjectConversionService;
use App\Services\QuotationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdditionalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotation_and_project_use_free_text_customer_end_user_and_alat_uji(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $director = User::factory()->create(['role' => 'Director']);
        $staff = User::factory()->create(['role' => 'Staff']);

        $workflow = app(QuotationWorkflow::class);
        $converter = app(ProjectConversionService::class);

        $quotation = $workflow->create($supervisor, [
            'judul' => 'Uji Vibrasi Motor',
            'customer_name' => 'PT Klien Bebas',
            'end_user_name' => 'Plant Balikpapan',
            'ppn_mode' => 'exclude',
            'scope' => 'Scope A',
            'pic_id' => $supervisor->id,
            'staff_ids' => [$staff->id],
            'alat_uji' => 'Vibration Analyzer (2 unit), Thermography Camera (1 unit)',
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDays(3)->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(10)->toDateString(),
            'deadline_laporan' => now()->addDays(5)->toDateString(),
            'items' => [
                ['deskripsi' => 'Jasa Uji', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000000, 'biaya_satuan' => 400000],
            ],
        ]);

        $this->actingAs($supervisor)
            ->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertSee('PT Klien Bebas')
            ->assertSee('Plant Balikpapan')
            ->assertSee('Vibration Analyzer (2 unit), Thermography Camera (1 unit)');

        $workflow->submitForApproval($quotation, $supervisor);
        $workflow->approve($quotation, $director);
        $project = $converter->convert($quotation, $supervisor);

        $this->assertSame('PT Klien Bebas', $project->customer_name);
        $this->assertSame('Plant Balikpapan', $project->end_user_name);
        $this->assertSame('Vibration Analyzer (2 unit), Thermography Camera (1 unit)', $project->alat_uji);

        $this->actingAs($supervisor)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('PT Klien Bebas')
            ->assertSee('Plant Balikpapan')
            ->assertSee('Vibration Analyzer (2 unit), Thermography Camera (1 unit)');
    }

    public function test_role_based_notifications_and_zero_overdue_bar(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $director = User::factory()->create(['role' => 'Director']);
        $staff = User::factory()->create(['role' => 'Staff']);

        // Awalnya tidak ada notifikasi & overdue bar 0%
        $this->assertSame(0, $director->unreadNotifications()->count());
        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada notifikasi baru.')
            ->assertSee('width: 0%;', false);

        // Submit quotation -> Director dapat notifikasi, Staff tidak
        $workflow = app(QuotationWorkflow::class);
        $quotation = $workflow->create($supervisor, [
            'judul' => 'Notif Test',
            'customer_name' => 'PT Klien',
            'end_user_name' => 'Site A',
            'ppn_mode' => 'exclude',
            'scope' => 'Scope',
            'pic_id' => $supervisor->id,
            'staff_ids' => [$staff->id],
            'alat_uji' => 'Clamp Meter Fluke 376 (1 unit)',
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDay()->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(5)->toDateString(),
            'deadline_laporan' => now()->addDays(3)->toDateString(),
            'items' => [
                ['deskripsi' => 'Item', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000, 'biaya_satuan' => 500],
            ],
        ]);
        $workflow->submitForApproval($quotation, $supervisor);

        $this->assertSame(1, $director->fresh()->unreadNotifications()->count());
        $this->assertSame(0, $staff->fresh()->unreadNotifications()->count());
    }

    public function test_master_data_routes_and_removed_roles_are_absent(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);

        $this->assertFalse(Route::has('customers.index'));
        $this->assertFalse(Route::has('end_users.index'));
        $this->assertFalse(Route::has('equipments.index'));

        // StaffController menolak role Finance dan Logistics
        $this->actingAs($supervisor)
            ->post(route('staffs.store'), [
                'name' => 'Test Finance',
                'email' => 'fin-test@example.com',
                'password' => 'secret123',
                'role' => 'Finance',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($supervisor)
            ->post(route('staffs.store'), [
                'name' => 'Test Logistics',
                'email' => 'log-test@example.com',
                'password' => 'secret123',
                'role' => 'Logistics',
            ])
            ->assertSessionHasErrors('role');

        // Sidebar Supervisor hanya menampilkan Data Staff (tanpa Customer, End User, Alat Uji)
        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Staff')
            ->assertDontSee('Data Customer')
            ->assertDontSee('Data End User')
            ->assertDontSee('>Alat Uji<', false);
    }

    public function test_staff_dashboard_progress_bars_sync_with_assigned_projects(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $staff = User::factory()->create(['role' => 'Staff']);

        $makeProject = function (int $seq, string $name, string $status, string $deadline) use ($supervisor, $staff): Project {
            $quotation = Quotation::create([
                'no_quotation' => sprintf('%03d/TD/QT/XII/2026', $seq),
                'judul' => $name,
                'customer_name' => 'PT Klien Bar',
                'end_user_name' => 'Site B',
                'created_by' => $supervisor->id,
                'valid_until' => now()->addDays(30)->toDateString(),
                'status' => 'converted',
            ]);

            $project = Project::create([
                'quotation_id' => $quotation->id,
                'customer_name' => 'PT Klien Bar',
                'end_user_name' => 'Site B',
                'name' => $name,
                'tgl_mulai' => now()->toDateString(),
                'tgl_jatuh_tempo_kontrak' => now()->addDays(20)->toDateString(),
                'deadline_laporan' => $deadline,
                'status_pekerjaan' => $status,
                'nilai_pekerjaan' => 1000000 * $seq,
            ]);
            $project->staff()->attach($staff->id);

            return $project;
        };

        // 0 proyek: kedua bar harus 0%
        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('width: 70%;', false)
            ->assertDontSee('width: 15%;', false)
            ->assertSee('0 dari 0 proyek penugasan berjalan');

        // 1 proyek Completed, 0 On Progress: bar tetap 0%
        $makeProject(1, 'Proyek Selesai', 'Completed', now()->subDay()->toDateString());

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('0 dari 1 proyek penugasan berjalan')
            ->assertSee('width: 0%;', false);

        // Tambah 2 proyek On Progress (1 aman, 1 mendekati deadline): tugas 2/3 (67%), deadline 1/2 (50%)
        $makeProject(2, 'Proyek Aktif Aman', 'On Progress', now()->addDays(15)->toDateString());
        $makeProject(3, 'Proyek Aktif Deadline Dekat', 'On Progress', now()->addDay()->toDateString());

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 dari 3 proyek penugasan berjalan')
            ->assertSee('width: 67%;', false)
            ->assertSee('width: 50%;', false);
    }
}
