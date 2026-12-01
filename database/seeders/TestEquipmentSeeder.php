<?php

namespace Database\Seeders;

use App\Models\TestEquipment;
use Illuminate\Database\Seeder;

class TestEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $equipments = [
            [
                'name' => 'Power Quality Analyzer',
                'brand_model' => 'Fluke 435-II',
                'unit_count' => 3,
                'serial_number' => 'FLK-435-001',
                'status' => 'Tersedia',
                'calibration_expiry' => now()->addYear()->toDateString(),
            ],
            [
                'name' => 'Insulation Tester 5kV',
                'brand_model' => 'Megger MIT525',
                'unit_count' => 2,
                'serial_number' => 'MGR-525-001',
                'status' => 'Tersedia',
                'calibration_expiry' => now()->addYear()->toDateString(),
            ],
            [
                'name' => 'Thermal Imager',
                'brand_model' => 'Fluke Ti401 PRO',
                'unit_count' => 2,
                'serial_number' => 'FLK-TI401-001',
                'status' => 'Tersedia',
                'calibration_expiry' => now()->addYear()->toDateString(),
            ],
            [
                'name' => 'Power Analyzer',
                'brand_model' => 'Hioki PW3390',
                'unit_count' => 2,
                'serial_number' => 'HIO-3390-001',
                'status' => 'Tersedia',
                'calibration_expiry' => now()->addYear()->toDateString(),
            ],
            [
                'name' => 'Clamp Meter True-RMS',
                'brand_model' => 'Fluke 376 FC',
                'unit_count' => 4,
                'serial_number' => 'FLK-376-001',
                'status' => 'Tersedia',
                'calibration_expiry' => now()->addYear()->toDateString(),
            ],
        ];

        foreach ($equipments as $item) {
            TestEquipment::firstOrCreate(
                ['serial_number' => $item['serial_number']],
                $item
            );
        }
    }
}
