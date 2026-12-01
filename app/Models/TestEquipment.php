<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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
    public function borrowedUnits(): int
    {
        return (int) DB::table('project_test_equipment')
            ->join('projects', 'projects.id', '=', 'project_test_equipment.project_id')
            ->where('project_test_equipment.test_equipment_id', $this->id)
            ->where('projects.status_pekerjaan', '!=', 'Completed')
            ->sum('project_test_equipment.qty');
    }

    /**
     * Sisa unit yang masih tersedia untuk dipinjam.
     */
    public function availableUnits(): int
    {
        if (in_array($this->status, ['Perbaikan', 'Kalibrasi'], true)) {
            return 0;
        }

        $borrowed = $this->borrowedUnits();
        if ($borrowed === 0 && $this->status === 'Sedang Dipinjam') {
            return 0;
        }

        return max(0, (int) $this->unit_count - $borrowed);
    }

    /**
     * Sinkronkan kolom status dengan sisa stok unit yang tersedia.
     */
    public function syncStatusFromStock(): void
    {
        if (in_array($this->status, ['Perbaikan', 'Kalibrasi'], true)) {
            return;
        }

        $remaining = max(0, (int) $this->unit_count - $this->borrowedUnits());
        $newStatus = $remaining > 0 ? 'Tersedia' : 'Sedang Dipinjam';
        if ($this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }
    }

    /**
     * Pastikan setiap alat uji punya sisa unit yang cukup pada rentang jadwal.
     *
     * @param array<int, int> $equipmentQuantities [equipment_id => qty]
     */
    public static function assertAvailableForSchedule(
        array $equipmentQuantities,
        ?\Carbon\Carbon $startDate,
        ?\Carbon\Carbon $endDate,
        ?int $excludeQuotationId = null
    ): void {
        if ($equipmentQuantities === []) {
            return;
        }

        $equipments = static::whereIn('id', array_keys($equipmentQuantities))->get()->keyBy('id');

        $dealQuotations = ($startDate && $endDate)
            ? Quotation::with('latestVersion')
                ->where('status', \App\Enums\QuotationStatus::DEAL)
                ->when($excludeQuotationId, fn ($q) => $q->where('id', '!=', $excludeQuotationId))
                ->get()
            : collect();

        foreach ($equipmentQuantities as $eqId => $reqQty) {
            $equipment = $equipments->get($eqId);
            if (! $equipment) {
                throw new \DomainException("Alat uji ID {$eqId} tidak ditemukan.");
            }

            if (in_array($equipment->status, ['Perbaikan', 'Kalibrasi'], true)) {
                throw new \DomainException("Alat uji \"{$equipment->name}\" sedang berstatus {$equipment->status}.");
            }

            if ($equipment->calibration_expiry && $endDate && $equipment->calibration_expiry->lt($endDate)) {
                throw new \DomainException("Kalibrasi alat \"{$equipment->name}\" kedaluwarsa sebelum jadwal selesai.");
            }

            $borrowedQuery = DB::table('project_test_equipment')
                ->join('projects', 'projects.id', '=', 'project_test_equipment.project_id')
                ->where('project_test_equipment.test_equipment_id', $eqId)
                ->where('projects.status_pekerjaan', 'On Progress');

            if ($startDate && $endDate) {
                $borrowedQuery->whereDate('projects.tgl_mulai', '<=', $endDate->toDateString())
                    ->whereDate('projects.tgl_selesai', '>=', $startDate->toDateString());
            }

            $borrowedOnSchedule = (int) $borrowedQuery->sum('project_test_equipment.qty');

            if ($borrowedOnSchedule === 0 && $equipment->status === 'Sedang Dipinjam') {
                throw new \DomainException("Alat uji \"{$equipment->name}\" berstatus Sedang Dipinjam dan tidak tersedia.");
            }

            $reservedByDeals = 0;
            if ($startDate && $endDate) {
                foreach ($dealQuotations as $other) {
                    $otherRencana = $other->latestVersion?->snapshot['rencana'] ?? [];
                    $otherEqIds = array_map('intval', $otherRencana['equipment_ids'] ?? []);
                    if (! in_array((int) $eqId, $otherEqIds, true)) {
                        continue;
                    }
                    $otherStart = ! empty($otherRencana['tgl_mulai']) ? \Carbon\Carbon::parse($otherRencana['tgl_mulai']) : null;
                    $otherEnd = ! empty($otherRencana['tgl_selesai']) ? \Carbon\Carbon::parse($otherRencana['tgl_selesai']) : $otherStart;

                    if ($otherStart && $otherEnd && $otherStart->lte($endDate) && $otherEnd->gte($startDate)) {
                        $reservedByDeals += max(1, (int) ($otherRencana['equipment_quantities'][$eqId] ?? 1));
                    }
                }
            }

            $available = max(0, (int) $equipment->unit_count - $borrowedOnSchedule - $reservedByDeals);

            if ($available <= 0) {
                throw new \DomainException("Alat uji \"{$equipment->name}\" sudah tidak tersedia (semua {$equipment->unit_count} unit sedang dipinjam/dipesan).");
            }

            if ($reqQty > $available) {
                throw new \DomainException("Alat uji \"{$equipment->name}\" hanya tersedia {$available} unit (dibutuhkan {$reqQty} unit).");
            }
        }
    }
}
