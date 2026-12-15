<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\City;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\AccommodationSeeder;
use Database\Seeders\CitySeeder;
use Database\Seeders\RoomTypeAccommodationSeeder;
use Database\Seeders\RoomTypeSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HotelRoomApiTest extends TestCase
{
    use RefreshDatabase;

    private Hotel $hotel;

    /** @var array<string, int> */
    private array $types;

    /** @var array<string, int> */
    private array $accs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            UserSeeder::class,
            CitySeeder::class,
            RoomTypeSeeder::class,
            AccommodationSeeder::class,
            RoomTypeAccommodationSeeder::class,
        ]);

        $city = City::query()->where('name', 'CARTAGENA')->firstOrFail();
        $this->hotel = Hotel::query()->create([
            'name' => 'DECAMERON CARTAGENA',
            'address' => 'CALLE 23 58-25',
            'city_id' => $city->id,
            'nit' => '12345678-9',
            'max_rooms' => 42,
        ]);

        /** @var array<string, int> $types */
        $types = RoomType::query()->pluck('id', 'name')->map(fn ($id) => (int) $id)->all();
        /** @var array<string, int> $accs */
        $accs = Accommodation::query()->pluck('id', 'name')->map(fn ($id) => (int) $id)->all();
        $this->types = $types;
        $this->accs = $accs;
        Sanctum::actingAs(User::query()->firstOrFail());
    }

    public function test_official_decameron_cartagena_flow_and_error_guards(): void
    {
        // 1. 25 ESTANDAR + SENCILLA -> 201 (quedan 17)
        $first = $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['ESTANDAR'],
            'accommodation_id' => $this->accs['SENCILLA'],
            'quantity' => 25,
        ]);
        $first->assertCreated()
            ->assertJsonPath('meta.assigned_rooms', 25)
            ->assertJsonPath('meta.available_rooms', 17);

        $firstRoomId = (int) $first->json('data.id');

        // 2. 12 JUNIOR + TRIPLE -> 201 (quedan 5)
        $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['JUNIOR'],
            'accommodation_id' => $this->accs['TRIPLE'],
            'quantity' => 12,
        ])
            ->assertCreated()
            ->assertJsonPath('meta.assigned_rooms', 37)
            ->assertJsonPath('meta.available_rooms', 5);

        // 3. 5 ESTANDAR + DOBLE -> 201 (total 42 / 42, disponibles 0)
        $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['ESTANDAR'],
            'accommodation_id' => $this->accs['DOBLE'],
            'quantity' => 5,
        ])
            ->assertCreated()
            ->assertJsonPath('meta.assigned_rooms', 42)
            ->assertJsonPath('meta.available_rooms', 0);

        // 4. Error: intentar agregar 1 habitación más supera el máximo (422)
        $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['SUITE'],
            'accommodation_id' => $this->accs['SENCILLA'],
            'quantity' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        // 5. Error: duplicar combinación ESTANDAR + SENCILLA en el mismo hotel (422)
        $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['ESTANDAR'],
            'accommodation_id' => $this->accs['SENCILLA'],
            'quantity' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['accommodation_id']);

        // 6. Editar primera fila de 25 a 20 -> libera 5 habitaciones
        $this->putJson("/api/v1/hotels/{$this->hotel->id}/rooms/{$firstRoomId}", [
            'room_type_id' => $this->types['ESTANDAR'],
            'accommodation_id' => $this->accs['SENCILLA'],
            'quantity' => 20,
        ])
            ->assertOk()
            ->assertJsonPath('meta.assigned_rooms', 37)
            ->assertJsonPath('meta.available_rooms', 5);

        // 7. Ahora sí permite asignar 5 SUITE + DOBLE
        $suiteRoom = $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['SUITE'],
            'accommodation_id' => $this->accs['DOBLE'],
            'quantity' => 5,
        ]);
        $suiteRoom->assertCreated()->assertJsonPath('meta.available_rooms', 0);

        // 8. Eliminar configuración libera el cupo
        $suiteRoomId = (int) $suiteRoom->json('data.id');
        $this->deleteJson("/api/v1/hotels/{$this->hotel->id}/rooms/{$suiteRoomId}")
            ->assertNoContent();

        $this->getJson("/api/v1/hotels/{$this->hotel->id}/rooms")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.assigned_rooms', 37)
            ->assertJsonPath('meta.available_rooms', 5);
    }

    public function test_rejects_all_five_invalid_type_accommodation_combinations(): void
    {
        $invalidCombinations = [
            ['ESTANDAR', 'TRIPLE'],
            ['ESTANDAR', 'CUADRUPLE'],
            ['JUNIOR', 'SENCILLA'],
            ['JUNIOR', 'DOBLE'],
            ['SUITE', 'CUADRUPLE'],
        ];

        foreach ($invalidCombinations as [$type, $acc]) {
            $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
                'room_type_id' => $this->types[$type],
                'accommodation_id' => $this->accs[$acc],
                'quantity' => 2,
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['accommodation_id']);
        }
    }

    public function test_returns_404_when_updating_or_deleting_room_from_another_hotel(): void
    {
        $otherHotel = Hotel::query()->create([
            'name' => 'DECAMERON BARU',
            'address' => 'KM 7 PLAYA BLANCA',
            'city_id' => $this->hotel->city_id,
            'nit' => '900888777-1',
            'max_rooms' => 30,
        ]);

        $created = $this->postJson("/api/v1/hotels/{$this->hotel->id}/rooms", [
            'room_type_id' => $this->types['ESTANDAR'],
            'accommodation_id' => $this->accs['SENCILLA'],
            'quantity' => 10,
        ])->assertCreated();

        $roomId = (int) $created->json('data.id');

        $this->putJson("/api/v1/hotels/{$otherHotel->id}/rooms/{$roomId}", [
            'room_type_id' => $this->types['ESTANDAR'],
            'accommodation_id' => $this->accs['SENCILLA'],
            'quantity' => 5,
        ])->assertNotFound();

        $this->deleteJson("/api/v1/hotels/{$otherHotel->id}/rooms/{$roomId}")
            ->assertNotFound();
    }
}
