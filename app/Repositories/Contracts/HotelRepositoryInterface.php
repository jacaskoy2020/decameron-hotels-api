<?php

namespace App\Repositories\Contracts;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Collection;

interface HotelRepositoryInterface
{
    /**
     * @return Collection<int, Hotel>
     */
    public function all(?string $search = null): Collection;

    public function findOrFailWithDetails(int $id): Hotel;

    public function findOrFail(int $id): Hotel;

    public function existsByNormalizedName(string $name, ?int $ignoreId = null): bool;

    public function existsByNormalizedNit(string $nit, ?int $ignoreId = null): bool;

    public function getAssignedRoomsSum(int $hotelId): int;

    /**
     * @param  array{name: string, address: string, city_id: int, nit: string, max_rooms: int}  $data
     */
    public function create(array $data): Hotel;

    /**
     * @param  array{name: string, address: string, city_id: int, nit: string, max_rooms: int}  $data
     */
    public function update(Hotel $hotel, array $data): Hotel;

    public function delete(Hotel $hotel): void;
}
