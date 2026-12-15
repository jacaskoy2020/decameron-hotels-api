<?php

namespace App\Repositories\Eloquent;

use App\Models\HotelRoom;
use App\Repositories\Contracts\HotelRoomRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentHotelRoomRepository implements HotelRoomRepositoryInterface
{
    public function getByHotel(int $hotelId): Collection
    {
        return HotelRoom::query()
            ->where('hotel_id', $hotelId)
            ->with(['roomType', 'accommodation'])
            ->orderBy('id')
            ->get();
    }

    public function findForHotelOrFail(int $hotelId, int $roomId): HotelRoom
    {
        return HotelRoom::query()
            ->where('hotel_id', $hotelId)
            ->where('id', $roomId)
            ->with(['roomType', 'accommodation'])
            ->firstOrFail();
    }

    public function existsCombination(
        int $hotelId,
        int $roomTypeId,
        int $accommodationId,
        ?int $ignoreRoomId = null
    ): bool {
        $query = HotelRoom::query()
            ->where('hotel_id', $hotelId)
            ->where('room_type_id', $roomTypeId)
            ->where('accommodation_id', $accommodationId);

        if ($ignoreRoomId !== null) {
            $query->where('id', '!=', $ignoreRoomId);
        }

        return $query->exists();
    }

    public function sumAssignedExcluding(int $hotelId, ?int $ignoreRoomId = null): int
    {
        $query = HotelRoom::query()->where('hotel_id', $hotelId);

        if ($ignoreRoomId !== null) {
            $query->where('id', '!=', $ignoreRoomId);
        }

        return (int) $query->sum('quantity');
    }

    public function create(int $hotelId, array $data): HotelRoom
    {
        $room = HotelRoom::query()->create([
            'hotel_id' => $hotelId,
            ...$data,
        ]);

        return $room->load(['roomType', 'accommodation']);
    }

    public function update(HotelRoom $room, array $data): HotelRoom
    {
        $room->update($data);

        return $room->fresh(['roomType', 'accommodation']) ?? $room;
    }

    public function delete(HotelRoom $room): void
    {
        $room->delete();
    }
}
