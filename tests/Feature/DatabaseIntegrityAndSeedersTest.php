<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\City;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\RoomType;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIntegrityAndSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_are_idempotent_and_load_decameron_cartagena_example(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(12, City::query()->count());
        $this->assertSame(3, RoomType::query()->count());
        $this->assertSame(4, Accommodation::query()->count());
        $this->assertSame(7, DB::table('room_type_accommodations')->count());
        $this->assertSame(1, Hotel::query()->count());

        $hotel = Hotel::query()->where('nit', '12345678-9')->firstOrFail();
        $this->assertSame('DECAMERON CARTAGENA', $hotel->name);
        $this->assertSame(42, $hotel->max_rooms);
        $this->assertSame(3, $hotel->rooms()->count());
        $this->assertSame(42, (int) $hotel->rooms()->sum('quantity'));
    }

    public function test_database_rejects_duplicate_hotel_name_case_insensitive(): void
    {
        $this->seed(DatabaseSeeder::class);
        $city = City::query()->firstOrFail();

        $this->expectException(QueryException::class);

        Hotel::query()->create([
            'name' => '  decameron cartagena  ',
            'address' => 'OTRA DIRECCION',
            'city_id' => $city->id,
            'nit' => '99999999-1',
            'max_rooms' => 10,
        ]);
    }

    public function test_database_rejects_invalid_room_type_accommodation_combination(): void
    {
        $this->seed(DatabaseSeeder::class);
        $hotel = Hotel::query()->firstOrFail();
        $junior = RoomType::query()->where('name', 'JUNIOR')->firstOrFail();
        $sencilla = Accommodation::query()->where('name', 'SENCILLA')->firstOrFail();

        $this->expectException(QueryException::class);

        HotelRoom::query()->create([
            'hotel_id' => $hotel->id,
            'room_type_id' => $junior->id,
            'accommodation_id' => $sencilla->id,
            'quantity' => 5,
        ]);
    }
}
