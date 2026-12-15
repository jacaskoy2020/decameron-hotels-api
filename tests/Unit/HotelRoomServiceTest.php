<?php

namespace Tests\Unit;

use App\DTOs\UpsertHotelRoomDTO;
use App\Exceptions\DomainValidationException;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Contracts\HotelRoomRepositoryInterface;
use App\Services\HotelRoomService;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HotelRoomServiceTest extends TestCase
{
    /**
     * @return array<string, array{int, int, bool}>
     */
    public static function roomTypeAccommodationMatrixProvider(): array
    {
        // IDs convencionales: Types 1=ESTANDAR, 2=JUNIOR, 3=SUITE; Acc 1=SENCILLA, 2=DOBLE, 3=TRIPLE, 4=CUADRUPLE
        return [
            'ESTANDAR + SENCILLA (valida)' => [1, 1, true],
            'ESTANDAR + DOBLE (valida)' => [1, 2, true],
            'ESTANDAR + TRIPLE (invalida)' => [1, 3, false],
            'ESTANDAR + CUADRUPLE (invalida)' => [1, 4, false],
            'JUNIOR + SENCILLA (invalida)' => [2, 1, false],
            'JUNIOR + DOBLE (invalida)' => [2, 2, false],
            'JUNIOR + TRIPLE (valida)' => [2, 3, true],
            'JUNIOR + CUADRUPLE (valida)' => [2, 4, true],
            'SUITE + SENCILLA (valida)' => [3, 1, true],
            'SUITE + DOBLE (valida)' => [3, 2, true],
            'SUITE + TRIPLE (valida)' => [3, 3, true],
            'SUITE + CUADRUPLE (invalida)' => [3, 4, false],
        ];
    }

    #[DataProvider('roomTypeAccommodationMatrixProvider')]
    public function test_assign_room_enforces_type_accommodation_matrix(
        int $roomTypeId,
        int $accommodationId,
        bool $isAllowed
    ): void {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $hotel = new Hotel(['max_rooms' => 50]);
        $hotel->id = 1;

        $hotelRepo = Mockery::mock(HotelRepositoryInterface::class);
        $hotelRepo->shouldReceive('findOrFail')->once()->with(1)->andReturn($hotel);

        $catalogRepo = Mockery::mock(CatalogRepositoryInterface::class);
        $catalogRepo->shouldReceive('isValidCombination')
            ->once()
            ->with($roomTypeId, $accommodationId)
            ->andReturn($isAllowed);

        $roomRepo = Mockery::mock(HotelRoomRepositoryInterface::class);
        if ($isAllowed) {
            $roomRepo->shouldReceive('existsCombination')->once()->with(1, $roomTypeId, $accommodationId, null)->andReturn(false);
            $roomRepo->shouldReceive('sumAssignedExcluding')->once()->with(1, null)->andReturn(10);
            $created = new HotelRoom(['hotel_id' => 1, 'room_type_id' => $roomTypeId, 'accommodation_id' => $accommodationId, 'quantity' => 5]);
            $roomRepo->shouldReceive('create')->once()->andReturn($created);
        }

        $service = new HotelRoomService($hotelRepo, $roomRepo, $catalogRepo);
        $dto = new UpsertHotelRoomDTO($roomTypeId, $accommodationId, 5);

        if (! $isAllowed) {
            $this->expectException(DomainValidationException::class);
            $service->assignRoom(1, $dto);
        } else {
            $result = $service->assignRoom(1, $dto);
            $this->assertSame(15, $result['meta']['assigned_rooms']);
            $this->assertSame(35, $result['meta']['available_rooms']);
        }
    }

    public function test_assign_room_rejects_exceeding_hotel_max_rooms(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $hotel = new Hotel(['max_rooms' => 42]);
        $hotel->id = 1;

        $hotelRepo = Mockery::mock(HotelRepositoryInterface::class);
        $hotelRepo->shouldReceive('findOrFail')->once()->with(1)->andReturn($hotel);

        $catalogRepo = Mockery::mock(CatalogRepositoryInterface::class);
        $catalogRepo->shouldReceive('isValidCombination')->once()->andReturn(true);

        $roomRepo = Mockery::mock(HotelRoomRepositoryInterface::class);
        $roomRepo->shouldReceive('existsCombination')->once()->andReturn(false);
        $roomRepo->shouldReceive('sumAssignedExcluding')->once()->with(1, null)->andReturn(40);
        $roomRepo->shouldNotReceive('create');

        $service = new HotelRoomService($hotelRepo, $roomRepo, $catalogRepo);

        try {
            $service->assignRoom(1, new UpsertHotelRoomDTO(1, 1, 5));
            $this->fail('Se esperaba DomainValidationException al superar el máximo.');
        } catch (DomainValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
            $this->assertStringContainsString('Disponibles: 2', $e->getMessage());
        }
    }

    public function test_assign_room_rejects_duplicate_combination_for_same_hotel(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $hotel = new Hotel(['max_rooms' => 42]);
        $hotel->id = 1;

        $hotelRepo = Mockery::mock(HotelRepositoryInterface::class);
        $hotelRepo->shouldReceive('findOrFail')->once()->with(1)->andReturn($hotel);

        $catalogRepo = Mockery::mock(CatalogRepositoryInterface::class);
        $catalogRepo->shouldReceive('isValidCombination')->once()->andReturn(true);

        $roomRepo = Mockery::mock(HotelRoomRepositoryInterface::class);
        $roomRepo->shouldReceive('existsCombination')->once()->with(1, 1, 1, null)->andReturn(true);
        $roomRepo->shouldNotReceive('create');

        $service = new HotelRoomService($hotelRepo, $roomRepo, $catalogRepo);

        try {
            $service->assignRoom(1, new UpsertHotelRoomDTO(1, 1, 5));
            $this->fail('Se esperaba DomainValidationException por combinación repetida.');
        } catch (DomainValidationException $e) {
            $this->assertArrayHasKey('accommodation_id', $e->errors());
        }
    }

    public function test_update_room_excludes_current_row_quantity_when_recalculating_capacity(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $hotel = new Hotel(['max_rooms' => 42]);
        $hotel->id = 1;

        $existing = new HotelRoom(['hotel_id' => 1, 'room_type_id' => 1, 'accommodation_id' => 1, 'quantity' => 25]);
        $existing->id = 10;

        $hotelRepo = Mockery::mock(HotelRepositoryInterface::class);
        $hotelRepo->shouldReceive('findOrFail')->once()->with(1)->andReturn($hotel);

        $catalogRepo = Mockery::mock(CatalogRepositoryInterface::class);
        $catalogRepo->shouldReceive('isValidCombination')->once()->with(1, 1)->andReturn(true);

        $roomRepo = Mockery::mock(HotelRoomRepositoryInterface::class);
        $roomRepo->shouldReceive('findForHotelOrFail')->once()->with(1, 10)->andReturn($existing);
        $roomRepo->shouldReceive('existsCombination')->once()->with(1, 1, 1, 10)->andReturn(false);
        $roomRepo->shouldReceive('sumAssignedExcluding')->once()->with(1, 10)->andReturn(17);
        $roomRepo->shouldReceive('update')->once()->andReturn($existing);

        $service = new HotelRoomService($hotelRepo, $roomRepo, $catalogRepo);
        $result = $service->updateRoom(1, 10, new UpsertHotelRoomDTO(1, 1, 25));

        $this->assertSame(42, $result['meta']['assigned_rooms']);
        $this->assertSame(0, $result['meta']['available_rooms']);
    }
}
