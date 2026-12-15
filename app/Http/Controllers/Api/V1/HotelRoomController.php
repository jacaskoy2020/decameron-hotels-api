<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\UpsertHotelRoomDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHotelRoomRequest;
use App\Http\Requests\UpdateHotelRoomRequest;
use App\Http\Resources\HotelRoomResource;
use App\Services\HotelRoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class HotelRoomController extends Controller
{
    public function __construct(
        private readonly HotelRoomService $hotelRoomService,
    ) {}

    public function index(int $hotel): JsonResponse
    {
        $result = $this->hotelRoomService->listByHotel($hotel);

        return response()->json([
            'data' => HotelRoomResource::collection($result['rooms'])->resolve(),
            'meta' => $result['meta'],
        ], 200);
    }

    public function store(StoreHotelRoomRequest $request, int $hotel): JsonResponse
    {
        /** @var array{room_type_id: int|string, accommodation_id: int|string, quantity: int|string} $validated */
        $validated = $request->validated();
        $result = $this->hotelRoomService->assignRoom($hotel, UpsertHotelRoomDTO::fromArray($validated));

        return response()->json([
            'data' => (new HotelRoomResource($result['room']))->resolve(),
            'meta' => $result['meta'],
        ], 201);
    }

    public function update(UpdateHotelRoomRequest $request, int $hotel, int $room): JsonResponse
    {
        /** @var array{room_type_id: int|string, accommodation_id: int|string, quantity: int|string} $validated */
        $validated = $request->validated();
        $result = $this->hotelRoomService->updateRoom($hotel, $room, UpsertHotelRoomDTO::fromArray($validated));

        return response()->json([
            'data' => (new HotelRoomResource($result['room']))->resolve(),
            'meta' => $result['meta'],
        ], 200);
    }

    public function destroy(int $hotel, int $room): Response
    {
        $this->hotelRoomService->removeRoom($hotel, $room);

        return response()->noContent();
    }
}
