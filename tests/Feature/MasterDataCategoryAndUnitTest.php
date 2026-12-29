<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KoperasiProduct;
use App\Models\ProductUnit;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataCategoryAndUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_update_and_delete_unused_category(): void
    {
        $response = $this->post(route('categories.store'), [
            'name' => 'Alat Kebersihan',
            'description' => 'Sabun, pel, dan perlengkapan kebersihan',
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Alat Kebersihan']);

        $category = Category::where('name', 'Alat Kebersihan')->firstOrFail();

        $this->put(route('categories.update', $category), [
            'name' => 'Kebersihan Dapur',
            'description' => 'Diperbarui',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Kebersihan Dapur']);

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_cannot_create_duplicate_or_empty_category(): void
    {
        Category::create(['name' => 'Bahan Pokok']);

        $this->post(route('categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->post(route('categories.store'), ['name' => 'Bahan Pokok'])
            ->assertSessionHasErrors('name');
    }

    public function test_cannot_delete_category_still_used_by_product(): void
    {
        $category = Category::create(['name' => 'Bahan Pokok']);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        KoperasiProduct::create([
            'category_id' => $category->id,
            'base_unit_id' => $unit->id,
            'sku' => 'KOP-TEST-01',
            'name' => 'Beras Uji',
            'min_stock' => 10,
        ]);

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_can_create_update_and_delete_unused_unit(): void
    {
        $this->post(route('units.store'), [
            'name' => 'Sachet',
            'symbol' => 'sct',
        ])->assertRedirect(route('units.index'));

        $unit = Unit::where('symbol', 'sct')->firstOrFail();

        $this->put(route('units.update', $unit), [
            'name' => 'Sachet Kecil',
            'symbol' => 'sck',
        ])->assertRedirect(route('units.index'));

        $this->assertDatabaseHas('units', ['id' => $unit->id, 'symbol' => 'sck']);

        $this->delete(route('units.destroy', $unit))
            ->assertRedirect(route('units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }

    public function test_cannot_delete_unit_used_as_base_or_conversion_unit(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $baseUnit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $packUnit = Unit::create(['name' => 'Dus', 'symbol' => 'dus']);

        $product = KoperasiProduct::create([
            'category_id' => $category->id,
            'base_unit_id' => $baseUnit->id,
            'sku' => 'KOP-TEST-02',
            'name' => 'Susu Uji',
            'min_stock' => 5,
        ]);

        ProductUnit::create([
            'koperasi_product_id' => $product->id,
            'unit_id' => $packUnit->id,
            'conversion_factor' => 12,
            'is_base' => false,
        ]);

        $this->delete(route('units.destroy', $baseUnit))
            ->assertRedirect(route('units.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['id' => $baseUnit->id]);

        $this->delete(route('units.destroy', $packUnit))
            ->assertRedirect(route('units.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['id' => $packUnit->id]);
    }

    public function test_search_filter_and_pagination_preserve_query_string(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            Category::create([
                'name' => sprintf('Kategori Uji %02d', $i),
                'description' => 'Deskripsi uji',
            ]);
        }

        Category::create(['name' => 'Lainnya']);

        $response = $this->get(route('categories.index', [
            'search' => 'Kategori Uji',
            'usage' => 'unused',
            'per_page' => 10,
            'page' => 2,
        ]));

        $response->assertOk();
        $response->assertSee('Kategori Uji 15');
        $response->assertDontSee('Lainnya');
        $response->assertSee('search=Kategori%20Uji', false);
        $response->assertSee('usage=unused', false);
        $response->assertSee('per_page=10', false);
    }
}
