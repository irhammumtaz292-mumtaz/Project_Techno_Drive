<?php

namespace Database\Seeders;

use App\Models\EndUser;
use Illuminate\Database\Seeder;

class EndUserSeeder extends Seeder
{
    public function run(): void
    {
        $endUsers = [
            [
                'name' => 'Plant Rolling Mill Cilegon',
                'location' => 'Cilegon, Banten',
                'pic_name' => 'Bpk. Rudi Hartono',
                'pic_phone' => '0812-3456-7890',
            ],
            [
                'name' => 'Pabrik Tuban Unit 4',
                'location' => 'Tuban, Jawa Timur',
                'pic_name' => 'Bpk. Dwi Santoso',
                'pic_phone' => '0813-9876-5432',
            ],
            [
                'name' => 'Kilang RU IV Cilacap',
                'location' => 'Cilacap, Jawa Tengah',
                'pic_name' => 'Ibu Dewi Lestari',
                'pic_phone' => '0811-2233-4455',
            ],
        ];

        foreach ($endUsers as $item) {
            EndUser::firstOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
