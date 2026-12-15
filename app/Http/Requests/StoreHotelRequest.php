<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHotelRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'nit' => ['required', 'string', 'max:30'],
            'max_rooms' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del hotel es obligatorio.',
            'address.required' => 'La dirección del hotel es obligatoria.',
            'city_id.required' => 'La ciudad es obligatoria.',
            'city_id.exists' => 'La ciudad seleccionada no es válida.',
            'nit.required' => 'El NIT es obligatorio.',
            'max_rooms.required' => 'El número máximo de habitaciones es obligatorio.',
            'max_rooms.integer' => 'El número máximo de habitaciones debe ser un entero.',
            'max_rooms.min' => 'El número máximo de habitaciones debe ser mayor a 0.',
        ];
    }
}
