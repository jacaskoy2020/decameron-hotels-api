<?php

namespace Tests\Feature;

use Database\Seeders\AccommodationSeeder;
use Database\Seeders\CitySeeder;
use Database\Seeders\RoomTypeAccommodationSeeder;
use Database\Seeders\RoomTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogs_endpoint_returns_cities_and_valid_room_type_matrix(): void
    {
        $this->seed([
            CitySeeder::class,
            RoomTypeSeeder::class,
            AccommodationSeeder::class,
            RoomTypeAccommodationSeeder::class,
        ]);

        $response = $this->getJson('/api/v1/catalogs');

        $response
            ->assertOk()
            ->assertJsonCount(12, 'data.cities')
            ->assertJsonCount(3, 'data.room_types');

        /** @var array<int, array{id: int, name: string, accommodations: array<int, array{id: int, name: string}>}> $roomTypes */
        $roomTypes = $response->json('data.room_types');

        $matrix = [];
        foreach ($roomTypes as $type) {
            $matrix[$type['name']] = array_column($type['accommodations'], 'name');
        }

        $this->assertSame(['SENCILLA', 'DOBLE'], $matrix['ESTANDAR']);
        $this->assertSame(['TRIPLE', 'CUADRUPLE'], $matrix['JUNIOR']);
        $this->assertSame(['SENCILLA', 'DOBLE', 'TRIPLE'], $matrix['SUITE']);
    }

    public function test_catalogs_endpoint_is_read_only(): void
    {
        $this->postJson('/api/v1/catalogs', ['name' => 'TEST'])->assertStatus(405);
    }
}
