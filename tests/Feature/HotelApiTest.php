<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HotelApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::query()->firstOrFail());
    }

    public function test_can_list_and_search_hotels_with_room_occupancy_summary(): void
    {
        $response = $this->getJson('/api/v1/hotels');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'DECAMERON CARTAGENA')
            ->assertJsonPath('data.0.max_rooms', 42)
            ->assertJsonPath('data.0.assigned_rooms', 42)
            ->assertJsonPath('data.0.available_rooms', 0);

        $this->getJson('/api/v1/hotels?search=12345678')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/hotels?search=NOEXISTE')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_can_create_hotel_and_rejects_duplicates_and_invalid_payload(): void
    {
        $santaMarta = City::query()->where('name', 'SANTA MARTA')->firstOrFail();

        $this->postJson('/api/v1/hotels', [
            'name' => 'DECAMERON GALEON',
            'address' => 'KM 17 VIA CIENAGA',
            'city_id' => $santaMarta->id,
            'nit' => '900111222-3',
            'max_rooms' => 80,
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'DECAMERON GALEON')
            ->assertJsonPath('data.assigned_rooms', 0)
            ->assertJsonPath('data.available_rooms', 80);

        // Duplicado por nombre (case-insensitive y con espacios)
        $this->postJson('/api/v1/hotels', [
            'name' => '  decameron galeon  ',
            'address' => 'OTRA DIRECCION',
            'city_id' => $santaMarta->id,
            'nit' => '900999888-1',
            'max_rooms' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        // Duplicado por NIT
        $this->postJson('/api/v1/hotels', [
            'name' => 'DECAMERON OTRO',
            'address' => 'OTRA DIRECCION',
            'city_id' => $santaMarta->id,
            'nit' => ' 900111222-3 ',
            'max_rooms' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nit']);

        // Campos inválidos (max_rooms = 0, ciudad inexistente)
        $this->postJson('/api/v1/hotels', [
            'name' => '',
            'address' => '',
            'city_id' => 99999,
            'nit' => '',
            'max_rooms' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'address', 'city_id', 'nit', 'max_rooms']);
    }

    public function test_can_show_hotel_detail_and_returns_404_when_missing(): void
    {
        $hotel = Hotel::query()->where('nit', '12345678-9')->firstOrFail();

        $this->getJson("/api/v1/hotels/{$hotel->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'DECAMERON CARTAGENA')
            ->assertJsonCount(3, 'data.rooms');

        $this->getJson('/api/v1/hotels/999999')
            ->assertNotFound();
    }

    public function test_can_update_hotel_and_blocks_reducing_max_rooms_below_assigned(): void
    {
        $hotel = Hotel::query()->where('nit', '12345678-9')->firstOrFail();

        // Bloquea bajar de 42 a 40 porque ya hay 42 asignadas
        $this->putJson("/api/v1/hotels/{$hotel->id}", [
            'name' => 'DECAMERON CARTAGENA',
            'address' => 'CALLE 23 58-25',
            'city_id' => $hotel->city_id,
            'nit' => '12345678-9',
            'max_rooms' => 40,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_rooms']);

        // Permite subir a 50
        $this->putJson("/api/v1/hotels/{$hotel->id}", [
            'name' => 'DECAMERON CARTAGENA',
            'address' => 'CALLE 23 58-25 MOD',
            'city_id' => $hotel->city_id,
            'nit' => '12345678-9',
            'max_rooms' => 50,
        ])
            ->assertOk()
            ->assertJsonPath('data.max_rooms', 50)
            ->assertJsonPath('data.available_rooms', 8);
    }

    public function test_can_delete_hotel_and_cascades_hotel_rooms(): void
    {
        $hotel = Hotel::query()->where('nit', '12345678-9')->firstOrFail();
        $this->assertSame(3, HotelRoom::query()->where('hotel_id', $hotel->id)->count());

        $this->deleteJson("/api/v1/hotels/{$hotel->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('hotels', ['id' => $hotel->id]);
        $this->assertSame(0, HotelRoom::query()->where('hotel_id', $hotel->id)->count());
    }
}
