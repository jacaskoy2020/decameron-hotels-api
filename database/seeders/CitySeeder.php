<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $cities = [
            'CARTAGENA',
            'SANTA MARTA',
            'SAN ANDRES',
            'BOGOTA',
            'MEDELLIN',
            'CALI',
            'BARRANQUILLA',
            'PEREIRA',
            'ARMENIA',
            'BARU',
            'BUCARAMANGA',
            'MANIZALES',
        ];

        foreach ($cities as $name) {
            City::query()->firstOrCreate(['name' => $name]);
        }
    }
}
