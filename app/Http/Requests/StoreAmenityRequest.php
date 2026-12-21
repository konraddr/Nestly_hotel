<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAmenityRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255', 'unique:amenities,name'],
            'icon' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(\App\Models\Amenity::ICONS))],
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
