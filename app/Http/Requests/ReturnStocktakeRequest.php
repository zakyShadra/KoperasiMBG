<?php

namespace App\Http\Requests;

use App\Policies\StocktakePolicy;
use Illuminate\Foundation\Http\FormRequest;

class ReturnStocktakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stocktake = $this->route('stocktake');

        return $stocktake && app(StocktakePolicy::class)->returnToGudang($this->user(), $stocktake);
    }

    public function rules(): array
    {
        return [
            'verification_note' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'verification_note.required' => 'Catatan pengembalian wajib diisi agar Gudang mengetahui hal yang perlu diperbaiki.',
            'verification_note.min' => 'Catatan pengembalian minimal 3 karakter.',
        ];
    }
}
