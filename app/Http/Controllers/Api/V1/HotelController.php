<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\CreateHotelDTO;
use App\DTOs\UpdateHotelDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHotelRequest;
use App\Http\Requests\UpdateHotelRequest;
use App\Http\Resources\HotelResource;
use App\Services\HotelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class HotelController extends Controller
{
    public function __construct(
        private readonly HotelService $hotelService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->query('search');
        $hotels = $this->hotelService->listHotels(is_string($search) ? $search : null);

        return HotelResource::collection($hotels);
    }

    public function store(StoreHotelRequest $request): JsonResponse
    {
        /** @var array{name: string, address: string, city_id: int|string, nit: string, max_rooms: int|string} $validated */
        $validated = $request->validated();
        $hotel = $this->hotelService->createHotel(CreateHotelDTO::fromArray($validated));

        return (new HotelResource($hotel))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $hotel): HotelResource
    {
        return new HotelResource($this->hotelService->getHotelDetail($hotel));
    }

    public function update(UpdateHotelRequest $request, int $hotel): HotelResource
    {
        /** @var array{name: string, address: string, city_id: int|string, nit: string, max_rooms: int|string} $validated */
        $validated = $request->validated();
        $updated = $this->hotelService->updateHotel($hotel, UpdateHotelDTO::fromArray($validated));

        return new HotelResource($updated);
    }

    public function destroy(int $hotel): Response
    {
        $this->hotelService->deleteHotel($hotel);

        return response()->noContent();
    }
}
