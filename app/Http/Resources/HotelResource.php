<?php

namespace App\Http\Resources;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Hotel
 *
 * @property int|string|null $assigned_rooms
 */
class HotelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $assigned = (int) ($this->assigned_rooms ?? 0);
        $available = max(0, $this->max_rooms - $assigned);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'nit' => $this->nit,
            'city' => new CityResource($this->whenLoaded('city')),
            'max_rooms' => $this->max_rooms,
            'assigned_rooms' => $assigned,
            'available_rooms' => $available,
            'rooms' => HotelRoomResource::collection($this->whenLoaded('rooms')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
