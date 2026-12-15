<?php

namespace Database\Seeders;

use App\Models\Accommodation;
use Illuminate\Database\Seeder;

class AccommodationSeeder extends Seeder
{
    public function run(): void
    {
        $accommodations = ['SENCILLA', 'DOBLE', 'TRIPLE', 'CUADRUPLE'];

        foreach ($accommodations as $name) {
            Accommodation::query()->firstOrCreate(['name' => $name]);
        }
    }
}
