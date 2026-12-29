<?php

namespace App\Http\Requests;

use App\Policies\KoperasiProductPolicy;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMinStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product && app(KoperasiProductPolicy::class)->updateMinStock($this->user(), $product);
    }

    public function rules(): array
    {
        return [
            'min_stock' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'min_stock.required' => 'Batas minimum stok wajib diisi.',
            'min_stock.integer' => 'Batas minimum stok harus berupa angka bulat.',
            'min_stock.min' => 'Batas minimum stok tidak boleh negatif.',
        ];
    }
}
