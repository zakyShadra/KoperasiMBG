<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', 'unique:units,name'],
            'symbol' => ['required', 'string', 'max:15', 'unique:units,symbol'],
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
