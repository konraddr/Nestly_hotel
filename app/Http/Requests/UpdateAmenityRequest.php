<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAmenityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $amenity = $this->route('amenity');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('amenities', 'name')->ignore($amenity?->id),
            ],
            'icon' => ['required', 'string', Rule::in(array_keys(\App\Models\Amenity::ICONS))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Podaj nazwę udogodnienia.',
            'name.unique' => 'Takie udogodnienie już jest w katalogu.',
            'icon.required' => 'Wybierz ikonę udogodnienia.',
            'icon.in' => 'Wybierz ikonę z listy.',
        ];
    }
}
