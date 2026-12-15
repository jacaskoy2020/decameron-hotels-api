<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'gerente@decameron.com'],
            [
                'name' => 'Gerente de Operaciones',
                'password' => 'Decameron2026*',
                'role' => 'gerente',
            ]
        );
    }
}
