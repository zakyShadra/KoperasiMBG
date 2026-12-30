<?php

namespace App\Http\Requests\Gudang;

use App\Services\Stock\StockService;
use Illuminate\Foundation\Http\FormRequest;

class StockInRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO (DEV-01): batasi ke role Gudang lewat Policy/middleware.
        return true;
    }

    public function rules(): array
    {
        return [
            'koperasi_product_id' => ['required', 'integer', 'exists:koperasi_products,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.StockService::MAX_STOCK],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'koperasi_product_id' => 'barang',
            'unit_id' => 'satuan',
            'quantity' => 'jumlah',
            'reason' => 'alasan',
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.min' => 'Jumlah harus lebih dari 0.',
            'quantity.integer' => 'Jumlah harus berupa bilangan bulat.',
        ];
    }
}
