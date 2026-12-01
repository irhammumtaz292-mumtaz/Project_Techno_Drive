<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\TestEquipment;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EquipmentAvailabilityService
{
    /**
     * Hitung total unit alat yang sedang dialokasikan ke proyek aktif (belum Completed).
     */
    public function activeProjectUnits(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): int
    {
        $query = DB::table('project_test_equipment')
            ->join('projects', 'projects.id', '=', 'project_test_equipment.project_id')
            ->where('project_test_equipment.test_equipment_id', $equipmentId)
            ->where('projects.status_pekerjaan', '!=', 'Completed');

        if ($startDate && $endDate) {
            $query->whereDate('projects.tgl_mulai', '<=', $endDate->toDateString())
                ->whereDate('projects.tgl_selesai', '>=', $startDate->toDateString());
        }

        return (int) $query->sum('project_test_equipment.qty');
    }

    /**
     * Hitung total unit yang direservasi quotation berstatus Deal (belum dikonversi) pada rentang jadwal.
     */
    public function dealReservedUnits(
        int $equipmentId,
        ?Carbon $startDate,
        ?Carbon $endDate,
        ?int $excludeQuotationId = null,
        ?Collection $dealQuotations = null
    ): int {
        if (! $startDate || ! $endDate) {
            return 0;
        }

        $quotations = $dealQuotations ?? Quotation::with('latestVersion')
            ->where('status', QuotationStatus::DEAL)
            ->when($excludeQuotationId, fn ($q) => $q->where('id', '!=', $excludeQuotationId))
            ->get();

        $reserved = 0;
        foreach ($quotations as $other) {
            if ($excludeQuotationId && (int) $other->id === $excludeQuotationId) {
                continue;
            }

            $otherRencana = $other->latestVersion?->snapshot['rencana'] ?? [];
            $otherQtys = $this->extractQuantities($otherRencana);
            if (! isset($otherQtys[$equipmentId])) {
                continue;
            }

            $otherStart = ! empty($otherRencana['tgl_mulai']) ? Carbon::parse($otherRencana['tgl_mulai']) : null;
            $otherEnd = ! empty($otherRencana['tgl_selesai']) ? Carbon::parse($otherRencana['tgl_selesai']) : $otherStart;

            if ($otherStart && $otherEnd && $otherStart->lte($endDate) && $otherEnd->gte($startDate)) {
                $reserved += $otherQtys[$equipmentId];
            }
        }

        return $reserved;
    }

    /**
     * Ringkasan kapasitas alat pada periode tertentu (atau global bila tanggal null).
     *
     * @return array{total: int, project_allocated: int, deal_reserved: int, allocated: int, available: int}
     */
    public function capacitySummary(
        TestEquipment $equipment,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        ?int $excludeQuotationId = null,
        ?Collection $dealQuotations = null
    ): array {
        $total = (int) $equipment->unit_count;
        $projectAllocated = $this->activeProjectUnits($equipment->id, $startDate, $endDate);
        $dealReserved = $this->dealReservedUnits($equipment->id, $startDate, $endDate, $excludeQuotationId, $dealQuotations);
        $allocated = $projectAllocated + $dealReserved;

        $available = in_array($equipment->status, ['Perbaikan', 'Kalibrasi'], true)
            ? 0
            : max(0, $total - $allocated);

        return [
            'total' => $total,
            'project_allocated' => $projectAllocated,
            'deal_reserved' => $dealReserved,
            'allocated' => $allocated,
            'available' => $available,
        ];
    }

    /**
     * Validasi ketersediaan seluruh alat dan kuantitas untuk jadwal tertentu.
     *
     * @param array<int, int> $equipmentQuantities [equipment_id => qty]
     */
    public function assertAvailableForSchedule(
        array $equipmentQuantities,
        ?Carbon $startDate,
        ?Carbon $endDate,
        ?int $excludeQuotationId = null,
        bool $lockForUpdate = false
    ): void {
        if ($equipmentQuantities === []) {
            return;
        }

        $query = TestEquipment::whereIn('id', array_keys($equipmentQuantities));
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }
        $equipments = $query->get()->keyBy('id');

        $dealQuotations = ($startDate && $endDate)
            ? Quotation::with('latestVersion')
                ->where('status', QuotationStatus::DEAL)
                ->when($excludeQuotationId, fn ($q) => $q->where('id', '!=', $excludeQuotationId))
                ->get()
            : collect();

        foreach ($equipmentQuantities as $eqId => $reqQty) {
            $reqQty = (int) $reqQty;
            if ($reqQty < 1) {
                throw new DomainException("Jumlah unit alat uji ID {$eqId} minimal 1.");
            }

            $equipment = $equipments->get($eqId);
            if (! $equipment) {
                throw new DomainException("Alat uji ID {$eqId} tidak ditemukan.");
            }

            if (in_array($equipment->status, ['Perbaikan', 'Kalibrasi'], true)) {
                throw new DomainException("Alat uji \"{$equipment->name}\" sedang berstatus {$equipment->status}.");
            }

            if ($equipment->calibration_expiry && $endDate && $equipment->calibration_expiry->lt($endDate)) {
                throw new DomainException("Kalibrasi alat \"{$equipment->name}\" kedaluwarsa sebelum jadwal selesai.");
            }

            $summary = $this->capacitySummary($equipment, $startDate, $endDate, $excludeQuotationId, $dealQuotations);

            if ($summary['available'] <= 0) {
                throw new DomainException("Alat uji \"{$equipment->name}\" sudah tidak tersedia (kapasitas {$summary['total']} unit penuh pada jadwal tersebut).");
            }

            if ($reqQty > $summary['available']) {
                throw new DomainException("Alat uji \"{$equipment->name}\" hanya tersedia {$summary['available']} unit (dibutuhkan {$reqQty} unit).");
            }
        }
    }

    /**
     * Sinkronkan kolom status alat berdasarkan total alokasi proyek aktif saat ini.
     */
    public function syncStatus(TestEquipment $equipment): void
    {
        if (in_array($equipment->status, ['Perbaikan', 'Kalibrasi'], true)) {
            return;
        }

        $remaining = max(0, (int) $equipment->unit_count - $this->activeProjectUnits($equipment->id));
        $newStatus = $remaining > 0 ? 'Tersedia' : 'Sedang Dipinjam';

        if ($equipment->status !== $newStatus) {
            $equipment->update(['status' => $newStatus]);
        }
    }

    /**
     * Ekstrak map [equipment_id => qty] dari snapshot['rencana'] dengan kompatibilitas data lama.
     *
     * @return array<int, int>
     */
    public function extractQuantities(array $rencana): array
    {
        $quantities = [];

        if (! empty($rencana['equipments']) && is_array($rencana['equipments'])) {
            foreach ($rencana['equipments'] as $entry) {
                $id = (int) ($entry['equipment_id'] ?? 0);
                if ($id > 0) {
                    $quantities[$id] = max(1, (int) ($entry['quantity'] ?? 1));
                }
            }

            if ($quantities !== []) {
                return $quantities;
            }
        }

        $ids = array_map('intval', $rencana['equipment_ids'] ?? []);
        $rawQtys = $rencana['equipment_quantities'] ?? [];
        foreach ($ids as $id) {
            if ($id > 0) {
                $quantities[$id] = max(1, (int) ($rawQtys[$id] ?? 1));
            }
        }

        return $quantities;
    }
}
