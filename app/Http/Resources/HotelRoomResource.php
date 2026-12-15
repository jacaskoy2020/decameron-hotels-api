<?php

namespace App\Http\Resources;

use App\Models\HotelRoom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HotelRoom
 */
class HotelRoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'hotel_id' => $this->hotel_id,
            'quantity' => $this->quantity,
            'room_type' => $this->whenLoaded('roomType', fn () => [
                'id' => $this->roomType->id,
                'name' => $this->roomType->name,
            ]),
            'accommodation' => $this->whenLoaded('accommodation', fn () => [
                'id' => $this->accommodation->id,
                'name' => $this->accommodation->name,
            ]),
        ];
    }
}
