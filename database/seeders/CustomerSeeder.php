<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'name' => 'PT Krakatau Steel (Persero) Tbk',
                'address' => 'Jl. Industri No. 5, Cilegon, Banten',
                'contact_person' => 'Bpk. Hendra Wijaya',
            ],
            [
                'name' => 'PT Semen Indonesia (Persero) Tbk',
                'address' => 'Jl. Veteran, Gresik, Jawa Timur',
                'contact_person' => 'Ibu Siti Rahmawati',
            ],
            [
                'name' => 'PT Pertamina (Persero)',
                'address' => 'Jl. Medan Merdeka Timur 1A, Jakarta Pusat',
                'contact_person' => 'Bpk. Agus Pratama',
            ],
        ];

        foreach ($customers as $item) {
            Customer::firstOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
