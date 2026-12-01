<?php

namespace App\Models;

use App\Services\EquipmentAvailabilityService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestEquipment extends Model
{
    use HasFactory;

    protected $table = 'test_equipments';

    protected $fillable = [
        'name',
        'brand_model',
        'unit_count',
        'serial_number',
        'status',
        'calibration_expiry',
    ];

    protected $casts = ['calibration_expiry' => 'date'];

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_test_equipment')->withPivot('qty');
    }

    /**
     * Total unit yang sedang dipinjam pada proyek aktif (belum Completed).
     */
    public function borrowedUnits(?Carbon $startDate = null, ?Carbon $endDate = null): int
    {
        return app(EquipmentAvailabilityService::class)->activeProjectUnits($this->id, $startDate, $endDate);
    }

    /**
     * Sisa unit yang masih tersedia untuk dipinjam.
     */
    public function availableUnits(?Carbon $startDate = null, ?Carbon $endDate = null, ?int $excludeQuotationId = null): int
    {
        return app(EquipmentAvailabilityService::class)
            ->capacitySummary($this, $startDate, $endDate, $excludeQuotationId)['available'];
    }

    /**
     * Sinkronkan kolom status dengan sisa stok unit yang tersedia.
     */
    public function syncStatusFromStock(): void
    {
        app(EquipmentAvailabilityService::class)->syncStatus($this);
    }

    /**
     * Pastikan setiap alat uji punya sisa unit yang cukup pada rentang jadwal.
     *
     * @param array<int, int> $equipmentQuantities [equipment_id => qty]
     */
    public static function assertAvailableForSchedule(
        array $equipmentQuantities,
        ?Carbon $startDate,
        ?Carbon $endDate,
        ?int $excludeQuotationId = null,
        bool $lockForUpdate = false
    ): void {
        app(EquipmentAvailabilityService::class)
            ->assertAvailableForSchedule($equipmentQuantities, $startDate, $endDate, $excludeQuotationId, $lockForUpdate);
    }
}
