<?php

namespace Database\Seeders;

use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = ['ESTANDAR', 'JUNIOR', 'SUITE'];

        foreach ($types as $name) {
            RoomType::query()->firstOrCreate(['name' => $name]);
        }
    }
}
