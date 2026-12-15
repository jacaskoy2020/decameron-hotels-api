<?php

namespace App\Repositories\Eloquent;

use App\Models\Hotel;
use App\Repositories\Contracts\HotelRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentHotelRepository implements HotelRepositoryInterface
{
    public function all(?string $search = null): Collection
    {
        $query = Hotel::query()
            ->with('city')
            ->withSum('rooms as assigned_rooms', 'quantity')
            ->orderByDesc('id');

        $term = trim((string) $search);
        if ($term !== '') {
            $pattern = '%'.$term.'%';
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('name', 'ILIKE', $pattern)
                    ->orWhere('nit', 'ILIKE', $pattern)
                    ->orWhereHas('city', function (Builder $cityQuery) use ($pattern): void {
                        $cityQuery->where('name', 'ILIKE', $pattern);
                    });
            });
        }

        return $query->get();
    }

    public function findOrFailWithDetails(int $id): Hotel
    {
        return Hotel::query()
            ->with(['city', 'rooms.roomType', 'rooms.accommodation'])
            ->withSum('rooms as assigned_rooms', 'quantity')
            ->findOrFail($id);
    }

    public function findOrFail(int $id): Hotel
    {
        return Hotel::query()->findOrFail($id);
    }

    public function existsByNormalizedName(string $name, ?int $ignoreId = null): bool
    {
        $query = Hotel::query()
            ->whereRaw('LOWER(TRIM(name)) = LOWER(TRIM(?))', [$name]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

    public function existsByNormalizedNit(string $nit, ?int $ignoreId = null): bool
    {
        $query = Hotel::query()
            ->whereRaw('LOWER(TRIM(nit)) = LOWER(TRIM(?))', [$nit]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

    public function getAssignedRoomsSum(int $hotelId): int
    {
        return (int) Hotel::query()
            ->findOrFail($hotelId)
            ->rooms()
            ->sum('quantity');
    }

    public function create(array $data): Hotel
    {
        $hotel = Hotel::query()->create($data);

        return $this->findOrFailWithDetails($hotel->id);
    }

    public function update(Hotel $hotel, array $data): Hotel
    {
        $hotel->update($data);

        return $this->findOrFailWithDetails($hotel->id);
    }

    public function delete(Hotel $hotel): void
    {
        $hotel->delete();
    }
}
