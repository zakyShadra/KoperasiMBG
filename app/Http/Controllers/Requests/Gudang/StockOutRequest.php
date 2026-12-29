<?php

namespace App\Http\Requests\Gudang;

use App\Models\KoperasiStockMovement;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockOutRequest extends FormRequest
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
            'type' => ['required', Rule::in([
                KoperasiStockMovement::TYPE_SALE,
                KoperasiStockMovement::TYPE_MANUAL_OUT,
            ])],
            // Penjualan MBG boleh tanpa alasan; keluar lainnya wajib beralasan.
            'reason' => [
                Rule::requiredIf(fn () => $this->input('type') === KoperasiStockMovement::TYPE_MANUAL_OUT),
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'koperasi_product_id' => 'barang',
            'unit_id' => 'satuan',
            'quantity' => 'jumlah',
            'type' => 'jenis keluar',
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
