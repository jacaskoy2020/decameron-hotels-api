<?php

namespace Database\Seeders;

use App\Models\Accommodation;
use App\Models\City;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

class DemoHotelSeeder extends Seeder
{
    public function run(): void
    {
        $cartagena = City::query()->where('name', 'CARTAGENA')->first();
        if (! $cartagena instanceof City) {
            return;
        }

        $hotel = Hotel::query()->firstOrCreate(
            ['nit' => '12345678-9'],
            [
                'name' => 'DECAMERON CARTAGENA',
                'address' => 'CALLE 23 58-25',
                'city_id' => $cartagena->id,
                'max_rooms' => 42,
            ]
        );

        $types = RoomType::query()->pluck('id', 'name');
        $accommodations = Accommodation::query()->pluck('id', 'name');

        $demoRooms = [
            ['type' => 'ESTANDAR', 'accommodation' => 'SENCILLA', 'quantity' => 25],
            ['type' => 'JUNIOR', 'accommodation' => 'TRIPLE', 'quantity' => 12],
            ['type' => 'ESTANDAR', 'accommodation' => 'DOBLE', 'quantity' => 5],
        ];

        foreach ($demoRooms as $item) {
            $roomTypeId = $types[$item['type']] ?? null;
            $accommodationId = $accommodations[$item['accommodation']] ?? null;
            if ($roomTypeId === null || $accommodationId === null) {
                continue;
            }

            HotelRoom::query()->firstOrCreate(
                [
                    'hotel_id' => $hotel->id,
                    'room_type_id' => $roomTypeId,
                    'accommodation_id' => $accommodationId,
                ],
                ['quantity' => $item['quantity']]
            );
        }
    }
}
