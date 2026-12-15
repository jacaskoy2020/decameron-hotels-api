<?php

namespace App\Repositories\Contracts;

use App\Models\HotelRoom;
use Illuminate\Database\Eloquent\Collection;

interface HotelRoomRepositoryInterface
{
    /**
     * @return Collection<int, HotelRoom>
     */
    public function getByHotel(int $hotelId): Collection;

    public function findForHotelOrFail(int $hotelId, int $roomId): HotelRoom;

    public function existsCombination(
        int $hotelId,
        int $roomTypeId,
        int $accommodationId,
        ?int $ignoreRoomId = null
    ): bool;

    public function sumAssignedExcluding(int $hotelId, ?int $ignoreRoomId = null): int;

    /**
     * @param  array{room_type_id: int, accommodation_id: int, quantity: int}  $data
     */
    public function create(int $hotelId, array $data): HotelRoom;

    /**
     * @param  array{room_type_id: int, accommodation_id: int, quantity: int}  $data
     */
    public function update(HotelRoom $room, array $data): HotelRoom;

    public function delete(HotelRoom $room): void;
}
