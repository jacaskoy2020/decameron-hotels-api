<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHotelRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'accommodation_id' => ['required', 'integer', 'exists:accommodations,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_type_id.required' => 'El tipo de habitación es obligatorio.',
            'room_type_id.exists' => 'El tipo de habitación seleccionado no es válido.',
            'accommodation_id.required' => 'La acomodación es obligatoria.',
            'accommodation_id.exists' => 'La acomodación seleccionada no es válida.',
            'quantity.required' => 'La cantidad de habitaciones es obligatoria.',
            'quantity.integer' => 'La cantidad debe ser un número entero.',
            'quantity.min' => 'La cantidad debe ser mayor a 0.',
        ];
    }
}
