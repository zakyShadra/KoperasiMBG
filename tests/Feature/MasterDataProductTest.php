<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataProductTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->setAttribute('role', $role);

        return $user;
    }

    public function test_can_create_product_with_conversion_units_and_initial_inventory(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $pcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $dus = Unit::create(['name' => 'Dus', 'symbol' => 'dus']);

        $response = $this->post(route('products.store'), [
            'sku' => 'KOP-101',
            'name' => 'Susu Kotak 200ml',
            'category_id' => $category->id,
            'base_unit_id' => $pcs->id,
            'barcode' => '8990001112223',
            'min_stock' => 24,
            'description' => 'Susu UHT kotak',
            'is_active' => '1',
            'base_purchase_price' => 3500,
            'base_selling_price' => 4500,
            'conversions' => [
                [
                    'unit_id' => $dus->id,
                    'conversion_factor' => 24,
                    'purchase_price' => 80000,
                    'selling_price' => 98000,
                ],
            ],
        ]);

        $response->assertRedirect(route('products.index'));

        $product = KoperasiProduct::where('sku', 'KOP-101')->firstOrFail();
        $this->assertSame('8990001112223', $product->barcode);
        $this->assertSame(24, $product->min_stock);

        $this->assertDatabaseHas('product_units', [
            'koperasi_product_id' => $product->id,
            'unit_id' => $pcs->id,
            'conversion_factor' => 1,
            'is_base' => true,
        ]);

        $this->assertDatabaseHas('product_units', [
            'koperasi_product_id' => $product->id,
            'unit_id' => $dus->id,
            'conversion_factor' => 24,
            'is_base' => false,
        ]);

        $this->assertDatabaseHas('koperasi_inventories', [
            'koperasi_product_id' => $product->id,
            'current_stock' => 0,
        ]);
    }

    public function test_gudang_and_manager_can_update_min_stock_but_other_roles_are_forbidden(): void
    {
        $category = Category::create(['name' => 'Bahan Pokok']);
        $kg = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $product = KoperasiProduct::create([
            'category_id' => $category->id,
            'base_unit_id' => $kg->id,
            'sku' => 'KOP-201',
            'name' => 'Beras Premium',
            'min_stock' => 20,
        ]);

        $gudang = $this->makeUserWithRole('gudang');
        $manager = $this->makeUserWithRole('manager');
        $finance = $this->makeUserWithRole('finance');
        $director = $this->makeUserWithRole('director');
        $barista = $this->makeUserWithRole('barista');

        $this->actingAs($gudang)
            ->patch(route('products.min-stock.update', $product), ['min_stock' => 30])
            ->assertRedirect(route('products.show', $product));
        $this->assertSame(30, $product->fresh()->min_stock);

        $this->actingAs($manager)
            ->patchJson(route('products.min-stock.update', $product), ['min_stock' => 45])
            ->assertOk()
            ->assertJsonPath('min_stock', 45);
        $this->assertSame(45, $product->fresh()->min_stock);

        $this->actingAs($finance)
            ->patch(route('products.min-stock.update', $product), ['min_stock' => 10])
            ->assertForbidden();
        $this->assertSame(45, $product->fresh()->min_stock);

        $this->actingAs($finance)
            ->put(route('products.update', $product), [
                'sku' => 'KOP-201',
                'name' => 'Beras Premium',
                'category_id' => $category->id,
                'base_unit_id' => $kg->id,
                'min_stock' => 10,
                'is_active' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($director)
            ->patch(route('products.min-stock.update', $product), ['min_stock' => 10])
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('products.store'), [
                'sku' => 'KOP-DIR',
                'name' => 'Tidak Boleh',
                'category_id' => $category->id,
                'base_unit_id' => $kg->id,
                'min_stock' => 5,
            ])
            ->assertForbidden();

        $this->actingAs($barista)
            ->get(route('products.index'))
            ->assertForbidden();
    }

    public function test_rejects_invalid_conversion_and_duplicate_sku_or_barcode(): void
    {
        $category = Category::create(['name' => 'Bumbu']);
        $pcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        KoperasiProduct::create([
            'category_id' => $category->id,
            'base_unit_id' => $pcs->id,
            'sku' => 'KOP-301',
            'name' => 'Garam',
            'barcode' => '899301',
            'min_stock' => 5,
        ]);

        $this->post(route('products.store'), [
            'sku' => 'KOP-301',
            'name' => 'Garam Baru',
            'category_id' => $category->id,
            'base_unit_id' => $pcs->id,
            'barcode' => '899301',
            'min_stock' => -1,
            'conversions' => [
                ['unit_id' => $pcs->id, 'conversion_factor' => 1],
            ],
        ])->assertSessionHasErrors([
            'sku',
            'barcode',
            'min_stock',
            'conversions.0.unit_id',
            'conversions.0.conversion_factor',
        ]);
    }

    public function test_cannot_delete_product_with_stock_but_can_delete_when_zero(): void
    {
        $category = Category::create(['name' => 'Kemasan']);
        $pcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $product = KoperasiProduct::create([
            'category_id' => $category->id,
            'base_unit_id' => $pcs->id,
            'sku' => 'KOP-401',
            'name' => 'Plastik Kemasan',
            'min_stock' => 10,
        ]);

        $inventory = KoperasiInventory::create([
            'koperasi_product_id' => $product->id,
            'current_stock' => 5,
        ]);

        $this->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('koperasi_products', ['id' => $product->id]);

        $inventory->update(['current_stock' => 0]);

        $this->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('koperasi_products', ['id' => $product->id]);
    }

    public function test_product_index_filters_by_category_and_low_stock(): void
    {
        $catA = Category::create(['name' => 'Bahan Pokok']);
        $catB = Category::create(['name' => 'Minuman']);
        $pcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $lowProduct = KoperasiProduct::create([
            'category_id' => $catA->id,
            'base_unit_id' => $pcs->id,
            'sku' => 'KOP-LOW',
            'name' => 'Produk Menipis',
            'min_stock' => 20,
        ]);
        KoperasiInventory::create(['koperasi_product_id' => $lowProduct->id, 'current_stock' => 10]);
        ProductUnit::create(['koperasi_product_id' => $lowProduct->id, 'unit_id' => $pcs->id, 'conversion_factor' => 1, 'is_base' => true]);

        $safeProduct = KoperasiProduct::create([
            'category_id' => $catB->id,
            'base_unit_id' => $pcs->id,
            'sku' => 'KOP-SAFE',
            'name' => 'Produk Aman',
            'min_stock' => 10,
        ]);
        KoperasiInventory::create(['koperasi_product_id' => $safeProduct->id, 'current_stock' => 50]);

        $response = $this->get(route('products.index', [
            'category_id' => $catA->id,
            'stock_status' => 'low',
        ]));

        $response->assertOk();
        $response->assertSee('Produk Menipis');
        $response->assertDontSee('Produk Aman');
    }
}
