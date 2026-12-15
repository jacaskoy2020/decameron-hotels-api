<?php

namespace App\Repositories\Eloquent;

use App\Models\City;
use App\Models\RoomType;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentCatalogRepository implements CatalogRepositoryInterface
{
    public function getCities(): Collection
    {
        return City::query()->orderBy('name')->get();
    }

    public function getRoomTypesWithAccommodations(): Collection
    {
        return RoomType::query()
            ->with('accommodations')
            ->orderBy('id')
            ->get();
    }

    public function isValidCombination(int $roomTypeId, int $accommodationId): bool
    {
        return DB::table('room_type_accommodations')
            ->where('room_type_id', $roomTypeId)
            ->where('accommodation_id', $accommodationId)
            ->exists();
    }
}
