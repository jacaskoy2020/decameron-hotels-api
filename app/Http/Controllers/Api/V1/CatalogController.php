<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Http\Resources\RoomTypeResource;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalogService,
    ) {}

    public function index(): JsonResponse
    {
        $catalogs = $this->catalogService->getAllCatalogs();

        return response()->json([
            'data' => [
                'cities' => CityResource::collection($catalogs['cities'])->resolve(),
                'room_types' => RoomTypeResource::collection($catalogs['room_types'])->resolve(),
            ],
        ], 200);
    }
}
