<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Stocktake;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StocktakeTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->setAttribute('role', $role);

        return $user;
    }

    protected function makeProductWithStock(string $sku, int $stock): KoperasiProduct
    {
        $category = Category::firstOrCreate(['name' => 'Bahan Pokok']);
        $unit = Unit::firstOrCreate(['symbol' => 'kg'], ['name' => 'Kilogram']);

        $product = KoperasiProduct::create([
            'category_id' => $category->id,
            'base_unit_id' => $unit->id,
            'sku' => $sku,
            'name' => 'Produk '.$sku,
            'min_stock' => 5,
        ]);

        KoperasiInventory::create([
            'koperasi_product_id' => $product->id,
            'current_stock' => $stock,
        ]);

        return $product;
    }

    public function test_gudang_can_create_edit_submit_and_locked_after_submission(): void
    {
        $gudang = $this->makeUserWithRole('gudang');
        $product = $this->makeProductWithStock('SO-001', 50);

        $this->actingAs($gudang)
            ->post(route('stocktakes.store'), [
                'opname_date' => '2026-12-29',
                'notes' => 'Opname mingguan',
                'items' => [
                    [
                        'koperasi_product_id' => $product->id,
                        'physical_stock' => 48,
                        'note' => 'Susut 2 kg',
                    ],
                ],
            ])
            ->assertRedirect();

        $stocktake = Stocktake::firstOrFail();
        $this->assertSame(Stocktake::STATUS_DRAFT, $stocktake->status);
        $this->assertDatabaseHas('stocktake_items', [
            'stocktake_id' => $stocktake->id,
            'koperasi_product_id' => $product->id,
            'system_stock' => 50,
            'physical_stock' => 48,
            'difference' => -2,
        ]);

        // Masih Draft: boleh diedit Gudang
        $this->actingAs($gudang)
            ->put(route('stocktakes.update', $stocktake), [
                'opname_date' => '2026-12-29',
                'notes' => 'Opname diperbarui',
                'items' => [
                    [
                        'koperasi_product_id' => $product->id,
                        'physical_stock' => 47,
                        'note' => 'Susut 3 kg',
                    ],
                ],
            ])
            ->assertRedirect(route('stocktakes.show', $stocktake));

        // Serahkan & kunci (AC-15)
        $this->actingAs($gudang)
            ->post(route('stocktakes.submit', $stocktake))
            ->assertRedirect(route('stocktakes.show', $stocktake));

        $this->assertSame(Stocktake::STATUS_SUBMITTED, $stocktake->fresh()->status);

        // Setelah diserahkan, Gudang ditolak 403 saat mencoba mengedit (BR-05, AC-15)
        $this->actingAs($gudang)
            ->get(route('stocktakes.edit', $stocktake))
            ->assertForbidden();

        $this->actingAs($gudang)
            ->put(route('stocktakes.update', $stocktake), [
                'opname_date' => '2026-12-29',
                'items' => [
                    [
                        'koperasi_product_id' => $product->id,
                        'physical_stock' => 50,
                    ],
                ],
            ])
            ->assertForbidden();
    }

    public function test_finance_verify_adjusts_stock_via_stock_service_and_records_movement(): void
    {
        $gudang = $this->makeUserWithRole('gudang');
        $finance = $this->makeUserWithRole('finance');

        $productDiff = $this->makeProductWithStock('SO-DIFF', 100);
        $productSame = $this->makeProductWithStock('SO-SAME', 40);

        $this->actingAs($gudang)->post(route('stocktakes.store'), [
            'opname_date' => '2026-12-29',
            'items' => [
                ['koperasi_product_id' => $productDiff->id, 'physical_stock' => 95, 'note' => 'Kurang 5'],
                ['koperasi_product_id' => $productSame->id, 'physical_stock' => 40, 'note' => null],
            ],
        ]);

        $stocktake = Stocktake::firstOrFail();
        $this->actingAs($gudang)->post(route('stocktakes.submit', $stocktake));

        // Gudang tidak boleh memverifikasi sendiri
        $this->actingAs($gudang)
            ->post(route('stocktakes.verify', $stocktake))
            ->assertForbidden();

        // Finance memverifikasi (AC-16)
        $this->actingAs($finance)
            ->post(route('stocktakes.verify', $stocktake), [
                'verification_note' => 'Sesuai hasil cek fisik',
            ])
            ->assertRedirect(route('stocktakes.show', $stocktake));

        $stocktake->refresh();
        $this->assertSame(Stocktake::STATUS_VERIFIED, $stocktake->status);
        $this->assertSame($finance->id, $stocktake->verified_by);

        // Stok disesuaikan melalui StockService
        $this->assertSame(95, $productDiff->inventory->fresh()->current_stock);
        $this->assertSame(40, $productSame->inventory->fresh()->current_stock);

        // Pergerakan stok tercatat hanya untuk item berselisih (BR-13)
        $this->assertDatabaseHas('koperasi_stock_movements', [
            'koperasi_product_id' => $productDiff->id,
            'type' => KoperasiStockMovement::TYPE_STOCKTAKE_ADJUSTMENT,
            'base_quantity' => -5,
            'stock_before' => 100,
            'stock_after' => 95,
            'reference_id' => $stocktake->id,
        ]);

        $this->assertDatabaseMissing('koperasi_stock_movements', [
            'koperasi_product_id' => $productSame->id,
            'type' => KoperasiStockMovement::TYPE_STOCKTAKE_ADJUSTMENT,
        ]);
    }

    public function test_finance_return_requires_note_and_gudang_must_create_new_revision(): void
    {
        $gudang = $this->makeUserWithRole('gudang');
        $finance = $this->makeUserWithRole('finance');
        $director = $this->makeUserWithRole('director');

        $product = $this->makeProductWithStock('SO-RET', 30);

        $this->actingAs($gudang)->post(route('stocktakes.store'), [
            'opname_date' => '2026-12-29',
            'items' => [
                ['koperasi_product_id' => $product->id, 'physical_stock' => 20],
            ],
        ]);

        $stocktake = Stocktake::firstOrFail();
        $this->actingAs($gudang)->post(route('stocktakes.submit', $stocktake));

        // Finance tidak boleh mengedit angka laporan (AC-17)
        $this->actingAs($finance)
            ->put(route('stocktakes.update', $stocktake), [
                'opname_date' => '2026-12-29',
                'items' => [
                    ['koperasi_product_id' => $product->id, 'physical_stock' => 30],
                ],
            ])
            ->assertForbidden();

        // Director read-only tidak boleh verifikasi atau kembalikan
        $this->actingAs($director)
            ->post(route('stocktakes.verify', $stocktake))
            ->assertForbidden();

        // Kembalikan tanpa catatan ditolak validasi
        $this->actingAs($finance)
            ->post(route('stocktakes.return', $stocktake), ['verification_note' => ''])
            ->assertSessionHasErrors('verification_note');

        // Kembalikan dengan catatan berhasil (AC-17)
        $this->actingAs($finance)
            ->post(route('stocktakes.return', $stocktake), [
                'verification_note' => 'Hitung ulang rak belakang',
            ])
            ->assertRedirect(route('stocktakes.show', $stocktake));

        $stocktake->refresh();
        $this->assertSame(Stocktake::STATUS_RETURNED, $stocktake->status);
        $this->assertSame(30, $product->inventory->fresh()->current_stock);

        // Laporan yang dikembalikan tetap tidak bisa diedit Gudang
        $this->actingAs($gudang)
            ->get(route('stocktakes.edit', $stocktake))
            ->assertForbidden();

        // Gudang membuat laporan ulang (revisi) yang tertaut
        $this->actingAs($gudang)
            ->post(route('stocktakes.revise', $stocktake))
            ->assertRedirect();

        $revision = Stocktake::where('resubmitted_from_id', $stocktake->id)->firstOrFail();
        $this->assertSame(Stocktake::STATUS_DRAFT, $revision->status);
    }
}
