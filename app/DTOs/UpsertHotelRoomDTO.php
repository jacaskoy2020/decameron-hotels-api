<?php

namespace App\DTOs;

readonly class UpsertHotelRoomDTO
{
    public function __construct(
        public int $roomTypeId,
        public int $accommodationId,
        public int $quantity,
    ) {}

    /**
     * @param  array{room_type_id: int|string, accommodation_id: int|string, quantity: int|string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            roomTypeId: (int) $data['room_type_id'],
            accommodationId: (int) $data['accommodation_id'],
            quantity: (int) $data['quantity'],
        );
    }

    /**
     * @return array{room_type_id: int, accommodation_id: int, quantity: int}
     */
    public function toArray(): array
    {
        return [
            'room_type_id' => $this->roomTypeId,
            'accommodation_id' => $this->accommodationId,
            'quantity' => $this->quantity,
        ];
    }
}
