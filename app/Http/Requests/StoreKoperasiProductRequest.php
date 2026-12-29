<?php

namespace App\Http\Requests;

use App\Policies\KoperasiProductPolicy;
use Illuminate\Foundation\Http\FormRequest;

class StoreKoperasiProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(KoperasiProductPolicy::class)->create($this->user());
    }

    protected function prepareForValidation(): void
    {
        $conversions = collect($this->input('conversions', []))
            ->filter(fn ($row) => is_array($row) && ! empty($row['unit_id']))
            ->values()
            ->all();

        $this->merge([
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'is_active' => $this->boolean('is_active', true),
            'conversions' => $conversions,
        ]);
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', 'unique:koperasi_products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'base_unit_id' => ['required', 'integer', 'exists:units,id'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:koperasi_products,barcode'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'base_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'base_selling_price' => ['nullable', 'numeric', 'min:0'],
            'conversions' => ['nullable', 'array'],
            'conversions.*.unit_id' => ['required', 'integer', 'exists:units,id', 'different:base_unit_id', 'distinct'],
            'conversions.*.conversion_factor' => ['required', 'integer', 'min:2'],
            'conversions.*.purchase_price' => ['nullable', 'numeric', 'min:0'],
            'conversions.*.selling_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'Kode barang (SKU) wajib diisi.',
            'sku.unique' => 'Kode barang (SKU) sudah digunakan.',
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'base_unit_id.required' => 'Satuan dasar wajib dipilih.',
            'base_unit_id.exists' => 'Satuan dasar tidak valid.',
            'barcode.unique' => 'Barcode sudah digunakan produk lain.',
            'min_stock.required' => 'Batas minimum stok wajib diisi.',
            'min_stock.integer' => 'Batas minimum stok harus berupa bilangan bulat.',
            'min_stock.min' => 'Batas minimum stok tidak boleh negatif.',
            'conversions.*.unit_id.different' => 'Satuan konversi tidak boleh sama dengan satuan dasar.',
            'conversions.*.unit_id.distinct' => 'Satuan konversi tidak boleh duplikat.',
            'conversions.*.conversion_factor.required' => 'Faktor konversi wajib diisi.',
            'conversions.*.conversion_factor.min' => 'Faktor konversi minimal 2.',
        ];
    }
}
