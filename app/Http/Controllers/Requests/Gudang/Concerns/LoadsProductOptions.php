<?php

namespace App\Http\Controllers\Gudang\Concerns;

use App\Models\KoperasiProduct;
use Illuminate\Support\Collection;

trait LoadsProductOptions
{
    /**
     * Barang aktif beserta satuan yang boleh dipilih (satuan dasar + satuan lain).
     *
     * @return Collection<int, array{id:int,label:string,stock:int,base_unit:string,units:array<int,array{id:int,name:string,factor:int}>}>
     */
    protected function productOptions(): Collection
    {
        return KoperasiProduct::query()
            ->where('is_active', true)
            ->with(['baseUnit', 'inventory', 'productUnits.unit'])
            ->orderBy('name')
            ->get()
            ->map(function (KoperasiProduct $product) {
                $units = collect([[
                    'id' => $product->base_unit_id,
                    'name' => $product->baseUnit->symbol,
                    'factor' => 1,
                ]]);

                foreach ($product->productUnits as $productUnit) {
                    if ($productUnit->unit_id === $product->base_unit_id) {
                        continue;
                    }
                    $units->push([
                        'id' => $productUnit->unit_id,
                        'name' => $productUnit->unit->symbol,
                        'factor' => $productUnit->conversion_factor,
                    ]);
                }

                return [
                    'id' => $product->id,
                    'label' => "{$product->sku} - {$product->name}",
                    'stock' => (int) ($product->inventory?->current_stock ?? 0),
                    'base_unit' => $product->baseUnit->symbol,
                    'units' => $units->values()->all(),
                ];
            })
            ->values();
    }
}
