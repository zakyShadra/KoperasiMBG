<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unit = $this->route('unit');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('units', 'name')->ignore($unit?->id),
            ],
            'symbol' => [
                'required',
                'string',
                'max:15',
                Rule::unique('units', 'symbol')->ignore($unit?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.max' => 'Nama satuan maksimal 50 karakter.',
            'name.unique' => 'Nama satuan sudah terdaftar.',
            'symbol.required' => 'Simbol satuan wajib diisi.',
            'symbol.max' => 'Simbol satuan maksimal 15 karakter.',
            'symbol.unique' => 'Simbol satuan sudah terdaftar.',
        ];
    }
}
