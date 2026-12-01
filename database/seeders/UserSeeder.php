<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_DEFAULT_PASSWORD');
        if (! $password) {
            throw new \RuntimeException('Isi SEED_DEFAULT_PASSWORD di .env sebelum menjalankan seeder.');
        }

        $users = [
            ['Supervisor',    'supervisor@technodrive.com', 'Supervisor'],
            ['Director',      'directur@technodrive.com',   'Director'],
            ['Teknisi',       'staff@technodrive.com',      'Staff'],
            ['Tim Finance',   'finance@technodrive.com',    'Finance'],
            ['Tim Logistics', 'logistik@technodrive.com',   'Logistics'],
        ];

        foreach ($users as [$name, $email, $role]) {
            // Password di-hash lewat cast 'hashed' pada model User.
            User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $password, 'role' => $role]
            );
        }
    }
}
