<?php

namespace Tests\Unit;

use App\DTOs\CreateHotelDTO;
use App\DTOs\UpdateHotelDTO;
use App\Exceptions\DomainValidationException;
use App\Models\Hotel;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Services\HotelService;
use Mockery;
use PHPUnit\Framework\TestCase;

class HotelServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_create_hotel_succeeds_when_name_and_nit_are_unique(): void
    {
        $dto = CreateHotelDTO::fromArray([
            'name' => '  DECAMERON BARU  ',
            'address' => '  KM 7 PLAYA BLANCA ',
            'city_id' => 1,
            'nit' => ' 900123456-7 ',
            'max_rooms' => 60,
        ]);

        $created = new Hotel($dto->toArray());
        $repo = Mockery::mock(HotelRepositoryInterface::class);
        $repo->shouldReceive('existsByNormalizedName')->once()->with('DECAMERON BARU', null)->andReturn(false);
        $repo->shouldReceive('existsByNormalizedNit')->once()->with('900123456-7', null)->andReturn(false);
        $repo->shouldReceive('create')->once()->with($dto->toArray())->andReturn($created);

        $service = new HotelService($repo);
        $this->assertSame($created, $service->createHotel($dto));
    }

    public function test_create_hotel_throws_when_name_or_nit_already_exists(): void
    {
        $dto = CreateHotelDTO::fromArray([
            'name' => 'DECAMERON CARTAGENA',
            'address' => 'CALLE 23 58-25',
            'city_id' => 1,
            'nit' => '12345678-9',
            'max_rooms' => 42,
        ]);

        $repo = Mockery::mock(HotelRepositoryInterface::class);
        $repo->shouldReceive('existsByNormalizedName')->once()->andReturn(true);
        $repo->shouldReceive('existsByNormalizedNit')->once()->andReturn(true);
        $repo->shouldNotReceive('create');

        $service = new HotelService($repo);

        try {
            $service->createHotel($dto);
            $this->fail('Se esperaba DomainValidationException por nombre y NIT duplicados.');
        } catch (DomainValidationException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertArrayHasKey('name', $e->errors());
            $this->assertArrayHasKey('nit', $e->errors());
        }
    }

    public function test_update_hotel_blocks_reducing_max_rooms_below_assigned(): void
    {
        $existing = new Hotel(['name' => 'DECAMERON CARTAGENA', 'max_rooms' => 42]);
        $existing->id = 1;

        $dto = UpdateHotelDTO::fromArray([
            'name' => 'DECAMERON CARTAGENA',
            'address' => 'CALLE 23 58-25',
            'city_id' => 1,
            'nit' => '12345678-9',
            'max_rooms' => 30,
        ]);

        $repo = Mockery::mock(HotelRepositoryInterface::class);
        $repo->shouldReceive('findOrFail')->once()->with(1)->andReturn($existing);
        $repo->shouldReceive('existsByNormalizedName')->once()->with('DECAMERON CARTAGENA', 1)->andReturn(false);
        $repo->shouldReceive('existsByNormalizedNit')->once()->with('12345678-9', 1)->andReturn(false);
        $repo->shouldReceive('getAssignedRoomsSum')->once()->with(1)->andReturn(42);
        $repo->shouldNotReceive('update');

        $service = new HotelService($repo);

        try {
            $service->updateHotel(1, $dto);
            $this->fail('Se esperaba DomainValidationException al reducir max_rooms por debajo de 42.');
        } catch (DomainValidationException $e) {
            $this->assertArrayHasKey('max_rooms', $e->errors());
        }
    }
}
