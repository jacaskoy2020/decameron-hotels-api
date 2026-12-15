<?php

namespace App\Services;

use App\DTOs\CreateHotelDTO;
use App\DTOs\UpdateHotelDTO;
use App\Exceptions\DomainValidationException;
use App\Models\Hotel;
use App\Repositories\Contracts\HotelRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class HotelService
{
    public function __construct(
        private readonly HotelRepositoryInterface $hotelRepository,
    ) {}

    /**
     * @return Collection<int, Hotel>
     */
    public function listHotels(?string $search = null): Collection
    {
        return $this->hotelRepository->all($search);
    }

    public function getHotelDetail(int $id): Hotel
    {
        return $this->hotelRepository->findOrFailWithDetails($id);
    }

    public function createHotel(CreateHotelDTO $dto): Hotel
    {
        $this->ensureHotelIsUnique($dto->name, $dto->nit);

        return $this->hotelRepository->create($dto->toArray());
    }

    public function updateHotel(int $id, UpdateHotelDTO $dto): Hotel
    {
        $hotel = $this->hotelRepository->findOrFail($id);

        $this->ensureHotelIsUnique($dto->name, $dto->nit, $hotel->id);

        $assignedRooms = $this->hotelRepository->getAssignedRoomsSum($hotel->id);
        if ($dto->maxRooms < $assignedRooms) {
            throw DomainValidationException::forField(
                'max_rooms',
                "El número máximo de habitaciones ({$dto->maxRooms}) no puede ser menor a las ya configuradas ({$assignedRooms})."
            );
        }

        return $this->hotelRepository->update($hotel, $dto->toArray());
    }

    public function deleteHotel(int $id): void
    {
        $hotel = $this->hotelRepository->findOrFail($id);
        $this->hotelRepository->delete($hotel);
    }

    private function ensureHotelIsUnique(string $name, string $nit, ?int $ignoreId = null): void
    {
        $errors = [];

        if ($this->hotelRepository->existsByNormalizedName($name, $ignoreId)) {
            $errors['name'] = ['Ya existe un hotel registrado con este nombre.'];
        }

        if ($this->hotelRepository->existsByNormalizedNit($nit, $ignoreId)) {
            $errors['nit'] = ['Ya existe un hotel registrado con este NIT.'];
        }

        if ($errors !== []) {
            $firstMessage = reset($errors)[0];
            throw new DomainValidationException($firstMessage, $errors);
        }
    }
}
