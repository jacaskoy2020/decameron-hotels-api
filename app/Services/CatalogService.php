<?php

namespace App\Services;

use App\Models\City;
use App\Models\RoomType;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class CatalogService
{
    public function __construct(
        private readonly CatalogRepositoryInterface $catalogRepository,
    ) {}

    /**
     * @return array{cities: Collection<int, City>, room_types: Collection<int, RoomType>}
     */
    public function getAllCatalogs(): array
    {
        return [
            'cities' => $this->catalogRepository->getCities(),
            'room_types' => $this->catalogRepository->getRoomTypesWithAccommodations(),
        ];
    }
}
