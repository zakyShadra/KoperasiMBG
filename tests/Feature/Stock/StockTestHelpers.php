<?php

namespace Tests\Feature\Stock;

use App\Models\Category;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\ProductUnit;
use App\Models\Unit;

trait StockTestHelpers
{
    private int $skuCounter = 0;

    /**
     * Barang dengan satuan dasar pcs dan satuan dus (1 dus = $perDus pcs).
     */
    protected function makeProduct(int $stock = 0, int $perDus = 12, int $minStock = 10, ?string $name = null): KoperasiProduct
    {
        $this->skuCounter++;

        $category = Category::query()->firstOrCreate(['name' => 'Bahan Pokok']);
        $pcs = Unit::query()->firstOrCreate(['symbol' => 'pcs'], ['name' => 'Pcs']);
        $dus = Unit::query()->firstOrCreate(['symbol' => 'dus'], ['name' => 'Dus']);

        $product = KoperasiProduct::query()->create([
            'category_id' => $category->id,
            'base_unit_id' => $pcs->id,
            'sku' => 'TST-'.str_pad((string) $this->skuCounter, 3, '0', STR_PAD_LEFT),
            'name' => $name ?? 'Barang Uji '.$this->skuCounter,
            'min_stock' => $minStock,
            'is_active' => true,
        ]);

        ProductUnit::query()->create([
            'koperasi_product_id' => $product->id,
            'unit_id' => $pcs->id,
            'conversion_factor' => 1,
            'is_base' => true,
        ]);
        ProductUnit::query()->create([
            'koperasi_product_id' => $product->id,
            'unit_id' => $dus->id,
            'conversion_factor' => $perDus,
            'is_base' => false,
        ]);

        KoperasiInventory::query()->create([
            'koperasi_product_id' => $product->id,
            'current_stock' => $stock,
        ]);

        return $product;
    }

    protected function unit(string $symbol): Unit
    {
        return Unit::query()->where('symbol', $symbol)->firstOrFail();
    }

    protected function stockOf(KoperasiProduct $product): int
    {
        return (int) KoperasiInventory::query()
            ->where('koperasi_product_id', $product->id)
            ->value('current_stock');
    }
}
