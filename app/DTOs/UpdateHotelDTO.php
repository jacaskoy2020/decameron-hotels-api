<?php

namespace App\DTOs;

readonly class UpdateHotelDTO
{
    public function __construct(
        public string $name,
        public string $address,
        public int $cityId,
        public string $nit,
        public int $maxRooms,
    ) {}

    /**
     * @param  array{name: string, address: string, city_id: int|string, nit: string, max_rooms: int|string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: trim($data['name']),
            address: trim($data['address']),
            cityId: (int) $data['city_id'],
            nit: trim($data['nit']),
            maxRooms: (int) $data['max_rooms'],
        );
    }

    /**
     * @return array{name: string, address: string, city_id: int, nit: string, max_rooms: int}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'address' => $this->address,
            'city_id' => $this->cityId,
            'nit' => $this->nit,
            'max_rooms' => $this->maxRooms,
        ];
    }
}
