<?php

namespace App\Repositories\Contracts;

use App\Models\City;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Collection;

interface CatalogRepositoryInterface
{
    /**
     * @return Collection<int, City>
     */
    public function getCities(): Collection;

    /**
     * @return Collection<int, RoomType>
     */
    public function getRoomTypesWithAccommodations(): Collection;

    public function isValidCombination(int $roomTypeId, int $accommodationId): bool;
}
