<?php

namespace Database\Seeders;

use App\Models\Accommodation;
use App\Models\RoomType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomTypeAccommodationSeeder extends Seeder
{
    public function run(): void
    {
        $matrix = [
            'ESTANDAR' => ['SENCILLA', 'DOBLE'],
            'JUNIOR' => ['TRIPLE', 'CUADRUPLE'],
            'SUITE' => ['SENCILLA', 'DOBLE', 'TRIPLE'],
        ];

        $types = RoomType::query()->pluck('id', 'name');
        $accommodations = Accommodation::query()->pluck('id', 'name');

        foreach ($matrix as $typeName => $allowedNames) {
            $typeId = $types[$typeName] ?? null;
            if ($typeId === null) {
                continue;
            }

            foreach ($allowedNames as $accName) {
                $accId = $accommodations[$accName] ?? null;
                if ($accId === null) {
                    continue;
                }

                DB::table('room_type_accommodations')->insertOrIgnore([
                    'room_type_id' => $typeId,
                    'accommodation_id' => $accId,
                ]);
            }
        }
    }
}
