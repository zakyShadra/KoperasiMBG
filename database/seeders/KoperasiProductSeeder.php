<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\ProductUnit;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class KoperasiProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'name');
        $units = Unit::pluck('id', 'symbol');

        $products = [
            [
                'sku' => 'KOP-001',
                'name' => 'Beras Medium',
                'category' => 'Bahan Pokok',
                'base_unit' => 'kg',
                'barcode' => '8991001000011',
                'min_stock' => 50,
                'initial_stock' => 125,
                'description' => 'Beras kualitas medium untuk kebutuhan harian dapur MBG',
                'units' => [
                    ['symbol' => 'kg', 'conversion_factor' => 1, 'purchase_price' => 13500, 'selling_price' => 14500, 'is_base' => true],
                    ['symbol' => 'krg', 'conversion_factor' => 25, 'purchase_price' => 330000, 'selling_price' => 355000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-002',
                'name' => 'Minyak Goreng Kemasan 1L',
                'category' => 'Bahan Pokok',
                'base_unit' => 'L',
                'barcode' => '8991001000028',
                'min_stock' => 24,
                'initial_stock' => 48,
                'description' => 'Minyak goreng sawit kemasan pouch 1 liter',
                'units' => [
                    ['symbol' => 'L', 'conversion_factor' => 1, 'purchase_price' => 16000, 'selling_price' => 17500, 'is_base' => true],
                    ['symbol' => 'dus', 'conversion_factor' => 12, 'purchase_price' => 188000, 'selling_price' => 205000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-003',
                'name' => 'Gula Pasir Putih',
                'category' => 'Bahan Pokok',
                'base_unit' => 'kg',
                'barcode' => '8991001000035',
                'min_stock' => 20,
                'initial_stock' => 22,
                'description' => 'Gula pasir kristal putih kemasan 1 kg',
                'units' => [
                    ['symbol' => 'kg', 'conversion_factor' => 1, 'purchase_price' => 16500, 'selling_price' => 18000, 'is_base' => true],
                    ['symbol' => 'krg', 'conversion_factor' => 50, 'purchase_price' => 800000, 'selling_price' => 875000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-004',
                'name' => 'Susu UHT Kotak 125ml',
                'category' => 'Minuman & Susu',
                'base_unit' => 'pcs',
                'barcode' => '8991001000042',
                'min_stock' => 40,
                'initial_stock' => 120,
                'description' => 'Susu UHT full cream untuk paket MBG',
                'units' => [
                    ['symbol' => 'pcs', 'conversion_factor' => 1, 'purchase_price' => 3000, 'selling_price' => 3500, 'is_base' => true],
                    ['symbol' => 'dus', 'conversion_factor' => 40, 'purchase_price' => 115000, 'selling_price' => 132000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-005',
                'name' => 'Air Mineral Botol 600ml',
                'category' => 'Minuman & Susu',
                'base_unit' => 'btl',
                'barcode' => '8991001000059',
                'min_stock' => 24,
                'initial_stock' => 72,
                'description' => 'Air mineral botol kemasan 600ml',
                'units' => [
                    ['symbol' => 'btl', 'conversion_factor' => 1, 'purchase_price' => 2500, 'selling_price' => 3000, 'is_base' => true],
                    ['symbol' => 'dus', 'conversion_factor' => 24, 'purchase_price' => 55000, 'selling_price' => 68000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-006',
                'name' => 'Kecap Manis Botol 520ml',
                'category' => 'Bumbu Dapur',
                'base_unit' => 'btl',
                'barcode' => '8991001000066',
                'min_stock' => 10,
                'initial_stock' => 11,
                'description' => 'Kecap manis botol untuk bumbu masakan',
                'units' => [
                    ['symbol' => 'btl', 'conversion_factor' => 1, 'purchase_price' => 19000, 'selling_price' => 21000, 'is_base' => true],
                    ['symbol' => 'dus', 'conversion_factor' => 12, 'purchase_price' => 222000, 'selling_price' => 246000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-007',
                'name' => 'Wadah Makanan Sekali Pakai',
                'category' => 'Kemasan & Perlengkapan',
                'base_unit' => 'pcs',
                'barcode' => '8991001000073',
                'min_stock' => 100,
                'initial_stock' => 250,
                'description' => 'Wadah food-grade untuk distribusi makanan',
                'units' => [
                    ['symbol' => 'pcs', 'conversion_factor' => 1, 'purchase_price' => 800, 'selling_price' => 1000, 'is_base' => true],
                    ['symbol' => 'pack', 'conversion_factor' => 50, 'purchase_price' => 38000, 'selling_price' => 45000, 'is_base' => false],
                ],
            ],
            [
                'sku' => 'KOP-008',
                'name' => 'Mi Telur Kering',
                'category' => 'Bahan Kering',
                'base_unit' => 'pcs',
                'barcode' => '8991001000080',
                'min_stock' => 20,
                'initial_stock' => 18,
                'description' => 'Mi telur kering kemasan bungkus',
                'units' => [
                    ['symbol' => 'pcs', 'conversion_factor' => 1, 'purchase_price' => 4500, 'selling_price' => 5500, 'is_base' => true],
                    ['symbol' => 'dus', 'conversion_factor' => 20, 'purchase_price' => 86000, 'selling_price' => 105000, 'is_base' => false],
                ],
            ],
        ];

        foreach ($products as $item) {
            $product = KoperasiProduct::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categories[$item['category']],
                    'base_unit_id' => $units[$item['base_unit']],
                    'name' => $item['name'],
                    'barcode' => $item['barcode'],
                    'min_stock' => $item['min_stock'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );

            foreach ($item['units'] as $unitData) {
                ProductUnit::updateOrCreate(
                    [
                        'koperasi_product_id' => $product->id,
                        'unit_id' => $units[$unitData['symbol']],
                    ],
                    [
                        'conversion_factor' => $unitData['conversion_factor'],
                        'purchase_price' => $unitData['purchase_price'],
                        'selling_price' => $unitData['selling_price'],
                        'is_base' => $unitData['is_base'],
                    ]
                );
            }

            KoperasiInventory::updateOrCreate(
                ['koperasi_product_id' => $product->id],
                [
                    'current_stock' => $item['initial_stock'],
                    'last_movement_at' => now(),
                ]
            );
        }
    }
}
