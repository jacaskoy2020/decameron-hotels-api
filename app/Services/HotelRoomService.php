<?php

namespace App\Services;

use App\DTOs\UpsertHotelRoomDTO;
use App\Exceptions\DomainValidationException;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Contracts\HotelRoomRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class HotelRoomService
{
    public function __construct(
        private readonly HotelRepositoryInterface $hotelRepository,
        private readonly HotelRoomRepositoryInterface $hotelRoomRepository,
        private readonly CatalogRepositoryInterface $catalogRepository,
    ) {}

    /**
     * @return array{rooms: Collection<int, HotelRoom>, meta: array{max_rooms: int, assigned_rooms: int, available_rooms: int}}
     */
    public function listByHotel(int $hotelId): array
    {
        $hotel = $this->hotelRepository->findOrFail($hotelId);
        $rooms = $this->hotelRoomRepository->getByHotel($hotel->id);
        $assigned = (int) $rooms->sum('quantity');

        return [
            'rooms' => $rooms,
            'meta' => $this->buildMeta($hotel, $assigned),
        ];
    }

    /**
     * @return array{room: HotelRoom, meta: array{max_rooms: int, assigned_rooms: int, available_rooms: int}}
     */
    public function assignRoom(int $hotelId, UpsertHotelRoomDTO $dto): array
    {
        return DB::transaction(function () use ($hotelId, $dto): array {
            $hotel = $this->hotelRepository->findOrFail($hotelId);
            $otherAssigned = $this->validateRoomAssignment($hotel, $dto, null);

            $room = $this->hotelRoomRepository->create($hotel->id, $dto->toArray());

            return [
                'room' => $room,
                'meta' => $this->buildMeta($hotel, $otherAssigned + $dto->quantity),
            ];
        });
    }

    /**
     * @return array{room: HotelRoom, meta: array{max_rooms: int, assigned_rooms: int, available_rooms: int}}
     */
    public function updateRoom(int $hotelId, int $roomId, UpsertHotelRoomDTO $dto): array
    {
        return DB::transaction(function () use ($hotelId, $roomId, $dto): array {
            $hotel = $this->hotelRepository->findOrFail($hotelId);
            $room = $this->hotelRoomRepository->findForHotelOrFail($hotel->id, $roomId);
            $otherAssigned = $this->validateRoomAssignment($hotel, $dto, $room->id);

            $updated = $this->hotelRoomRepository->update($room, $dto->toArray());

            return [
                'room' => $updated,
                'meta' => $this->buildMeta($hotel, $otherAssigned + $dto->quantity),
            ];
        });
    }

    public function removeRoom(int $hotelId, int $roomId): void
    {
        $hotel = $this->hotelRepository->findOrFail($hotelId);
        $room = $this->hotelRoomRepository->findForHotelOrFail($hotel->id, $roomId);
        $this->hotelRoomRepository->delete($room);
    }

    private function validateRoomAssignment(
        Hotel $hotel,
        UpsertHotelRoomDTO $dto,
        ?int $ignoreRoomId
    ): int {
        if ($dto->quantity < 1) {
            throw DomainValidationException::forField(
                'quantity',
                'La cantidad de habitaciones debe ser mayor a 0.'
            );
        }

        if (! $this->catalogRepository->isValidCombination($dto->roomTypeId, $dto->accommodationId)) {
            throw DomainValidationException::forField(
                'accommodation_id',
                'La acomodación seleccionada no está permitida para el tipo de habitación indicado.'
            );
        }

        if ($this->hotelRoomRepository->existsCombination(
            $hotel->id,
            $dto->roomTypeId,
            $dto->accommodationId,
            $ignoreRoomId
        )) {
            throw DomainValidationException::forField(
                'accommodation_id',
                'Ya existe una configuración con este tipo de habitación y acomodación para el hotel.'
            );
        }

        $otherAssigned = $this->hotelRoomRepository->sumAssignedExcluding($hotel->id, $ignoreRoomId);
        $available = max(0, $hotel->max_rooms - $otherAssigned);

        if ($dto->quantity > $available) {
            throw DomainValidationException::forField(
                'quantity',
                "La cantidad supera el máximo permitido para el hotel ({$hotel->max_rooms}). Disponibles: {$available}."
            );
        }

        return $otherAssigned;
    }

    /**
     * @return array{max_rooms: int, assigned_rooms: int, available_rooms: int}
     */
    private function buildMeta(Hotel $hotel, int $assigned): array
    {
        return [
            'max_rooms' => $hotel->max_rooms,
            'assigned_rooms' => $assigned,
            'available_rooms' => max(0, $hotel->max_rooms - $assigned),
        ];
    }
}
