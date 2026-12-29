<?php

namespace App\Http\Requests;

use App\Policies\StocktakePolicy;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStocktakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stocktake = $this->route('stocktake');

        return $stocktake && app(StocktakePolicy::class)->update($this->user(), $stocktake);
    }

    public function rules(): array
    {
        return [
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.koperasi_product_id' => ['required', 'integer', 'exists:koperasi_products,id', 'distinct'],
            'items.*.physical_stock' => ['required', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'opname_date.required' => 'Tanggal stock opname wajib diisi.',
            'items.required' => 'Minimal satu produk harus dimasukkan dalam stock opname.',
            'items.*.physical_stock.required' => 'Stok fisik wajib diisi.',
            'items.*.physical_stock.integer' => 'Stok fisik harus berupa angka bulat.',
            'items.*.physical_stock.min' => 'Stok fisik tidak boleh negatif.',
        ];
    }
}
