<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EndUser;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\TestEquipment;
use App\Models\User;
use App\Services\ProjectConversionService;
use App\Services\QuotationWorkflow;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\EndUserSeeder;
use Database\Seeders\TestEquipmentSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdditionalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeders_populate_data_and_are_idempotent(): void
    {
        $this->seed([CustomerSeeder::class, EndUserSeeder::class, TestEquipmentSeeder::class]);
        $firstCounts = [Customer::count(), EndUser::count(), TestEquipment::count()];

        $this->seed([CustomerSeeder::class, EndUserSeeder::class, TestEquipmentSeeder::class]);

        $this->assertGreaterThan(0, $firstCounts[0]);
        $this->assertGreaterThan(0, $firstCounts[1]);
        $this->assertGreaterThan(0, $firstCounts[2]);
        $this->assertSame($firstCounts, [Customer::count(), EndUser::count(), TestEquipment::count()]);
    }

    public function test_equipment_remains_usable_while_units_available_and_blocks_when_exhausted(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $logistics = User::factory()->create(['role' => 'Logistics']);
        $finance = User::factory()->create(['role' => 'Finance']);
        $director = User::factory()->create(['role' => 'Director']);
        $staff = User::factory()->create(['role' => 'Staff']);
        $customer = Customer::create(['name' => 'PT Klien']);
        $endUser = EndUser::create(['name' => 'Site A']);

        $eq = TestEquipment::create([
            'name' => 'Power Quality Analyzer',
            'brand_model' => 'Fluke 435-II',
            'unit_count' => 3,
            'serial_number' => 'FLK-TEST-01',
            'status' => 'Tersedia',
            'calibration_expiry' => now()->addYear()->toDateString(),
        ]);

        $q0 = Quotation::create([
            'no_quotation' => '000/TD/QT/XII/2026',
            'judul' => 'Proyek Berjalan',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'created_by' => $supervisor->id,
            'valid_until' => now()->addDays(30)->toDateString(),
            'status' => 'converted',
        ]);

        // Proyek aktif meminjam 1 unit -> sisa 2 unit, masih Tersedia
        $activeProject = Project::create([
            'quotation_id' => $q0->id,
            'name' => 'Proyek Berjalan',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'pic_id' => $supervisor->id,
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDays(5)->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(10)->toDateString(),
            'deadline_laporan' => now()->addDays(7)->toDateString(),
            'status_pekerjaan' => 'On Progress',
        ]);
        $activeProject->equipments()->attach($eq->id, ['qty' => 1]);
        $eq->syncStatusFromStock();

        $this->assertSame(2, $eq->fresh()->availableUnits());
        $this->assertSame('Tersedia', $eq->fresh()->status);

        $workflow = app(QuotationWorkflow::class);
        $converter = app(ProjectConversionService::class);

        // Quotation meminjam 2 unit -> harus berhasil diverifikasi & dikonversi
        $q1 = $workflow->create($supervisor, [
            'judul' => 'Uji 2 Unit',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'ppn_mode' => 'exclude',
            'scope' => 'Scope A',
            'pic_id' => $supervisor->id,
            'staff_ids' => [$staff->id],
            'equipment_ids' => [$eq->id],
            'equipment_qty' => [$eq->id => 2],
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDays(3)->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(10)->toDateString(),
            'deadline_laporan' => now()->addDays(5)->toDateString(),
            'items' => [
                ['deskripsi' => 'Jasa Uji', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000000, 'biaya_satuan' => 400000],
            ],
        ]);

        $workflow->verify($q1, $logistics, 'alat', 'verified');
        $workflow->verify($q1, $finance, 'biaya', 'verified');
        $workflow->verify($q1, $finance, 'pembayaran', 'verified', null, 'dummy/bukti.pdf');
        $workflow->submitForApproval($q1, $supervisor);
        $workflow->approve($q1, $director);
        $p2 = $converter->convert($q1, $supervisor);

        $this->assertDatabaseHas('project_test_equipment', [
            'project_id' => $p2->id,
            'test_equipment_id' => $eq->id,
            'qty' => 2,
        ]);
        $this->assertSame(0, $eq->fresh()->availableUnits());
        $this->assertSame('Sedang Dipinjam', $eq->fresh()->status);

        // Quotation berikutnya minta 1 unit saat stok 0 -> harus ditolak
        $q2 = $workflow->create($supervisor, [
            'judul' => 'Uji Saat Habis',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'ppn_mode' => 'exclude',
            'scope' => 'Scope B',
            'pic_id' => $supervisor->id,
            'staff_ids' => [$staff->id],
            'equipment_ids' => [$eq->id],
            'equipment_qty' => [$eq->id => 1],
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDays(2)->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(10)->toDateString(),
            'deadline_laporan' => now()->addDays(5)->toDateString(),
            'items' => [
                ['deskripsi' => 'Jasa Uji', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000000, 'biaya_satuan' => 400000],
            ],
        ]);

        $this->expectException(DomainException::class);
        $workflow->verify($q2, $logistics, 'alat', 'verified');
    }

    public function test_role_based_notifications_and_zero_overdue_bar(): void
    {
        $supervisor = User::factory()->create(['role' => 'Supervisor']);
        $logistics = User::factory()->create(['role' => 'Logistics']);
        $finance = User::factory()->create(['role' => 'Finance']);
        $staff = User::factory()->create(['role' => 'Staff']);
        $customer = Customer::create(['name' => 'PT Klien']);
        $endUser = EndUser::create(['name' => 'Site A']);
        $eq = TestEquipment::create([
            'name' => 'Clamp Meter',
            'brand_model' => 'Fluke 376',
            'unit_count' => 1,
            'serial_number' => 'FLK-376-T1',
            'status' => 'Tersedia',
        ]);

        // Awalnya tidak ada notifikasi & overdue bar 0%
        $this->assertSame(0, $logistics->unreadNotifications()->count());
        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada notifikasi baru.')
            ->assertSee('width: 0%;', false);

        // Buat quotation -> Logistics & Finance dapat notifikasi, Staff tidak
        $workflow = app(QuotationWorkflow::class);
        $workflow->create($supervisor, [
            'judul' => 'Notif Test',
            'customer_id' => $customer->id,
            'end_user_id' => $endUser->id,
            'ppn_mode' => 'exclude',
            'scope' => 'Scope',
            'pic_id' => $supervisor->id,
            'staff_ids' => [$staff->id],
            'equipment_ids' => [$eq->id],
            'equipment_qty' => [$eq->id => 1],
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDay()->toDateString(),
            'tgl_jatuh_tempo_kontrak' => now()->addDays(5)->toDateString(),
            'deadline_laporan' => now()->addDays(3)->toDateString(),
            'items' => [
                ['deskripsi' => 'Item', 'qty' => 1, 'satuan' => 'lot', 'harga_satuan' => 1000, 'biaya_satuan' => 500],
            ],
        ]);

        $this->assertSame(1, $logistics->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $finance->fresh()->unreadNotifications()->count());
        $this->assertSame(0, $staff->fresh()->unreadNotifications()->count());

        // Dashboard Staff menampilkan kartu Proyek Berhasil & bar 0% saat belum ada proyek
        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PENUGASAN AKTIF SAYA')
            ->assertSee('PROYEK BERHASIL')
            ->assertSee('STATUS DEADLINE LAPORAN')
            ->assertSee('width: 0%;', false);
    }
}
