<?php

namespace Tests\Feature\Stock;

use App\Exceptions\Stock\InsufficientStockException;
use App\Exceptions\Stock\InvalidStockMovementException;
use App\Exceptions\Stock\InvalidStockQuantityException;
use App\Exceptions\Stock\InvalidStockUnitException;
use App\Models\KoperasiInventory;
use App\Models\KoperasiStockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;
    use StockTestHelpers;

    private StockService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new StockService;
    }

    // AC-01: 10 dus (1 dus = 12 pcs) -> stok bertambah 120 pcs dan riwayat tercatat.
    public function test_stock_in_converts_unit_to_base_and_records_movement(): void
    {
        $product = $this->makeProduct(stock: 5, perDus: 12);
        $user = User::factory()->create();

        $movement = $this->service->stockIn(
            $product, 10, $this->unit('dus'),
            reason: 'Hibah dari donatur', actor: $user,
        );

        $this->assertSame(125, $this->stockOf($product));
        $this->assertSame(120, $movement->base_quantity);
        $this->assertSame(10, $movement->quantity);
        $this->assertSame(12, $movement->conversion_factor);
        $this->assertSame(5, $movement->stock_before);
        $this->assertSame(125, $movement->stock_after);
        $this->assertSame(KoperasiStockMovement::TYPE_MANUAL_IN, $movement->type);
        $this->assertSame($user->id, $movement->created_by);
        $this->assertNotNull($movement->moved_at);
    }

    public function test_stock_in_without_unit_uses_base_unit(): void
    {
        $product = $this->makeProduct(stock: 0);

        $movement = $this->service->stockIn($product, 7, reason: 'Koreksi');

        $this->assertSame(7, $this->stockOf($product));
        $this->assertSame($product->base_unit_id, $movement->unit_id);
        $this->assertSame(1, $movement->conversion_factor);
    }

    public function test_stock_in_accepts_product_id(): void
    {
        $product = $this->makeProduct(stock: 1);

        $this->service->stockIn($product->id, 2, reason: 'Koreksi');

        $this->assertSame(3, $this->stockOf($product));
    }

    // AC-02: jumlah 0 atau negatif ditolak dan stok tidak berubah.
    public function test_zero_or_negative_quantity_is_rejected(): void
    {
        $product = $this->makeProduct(stock: 10);

        foreach ([0, -3] as $quantity) {
            try {
                $this->service->stockIn($product, $quantity, reason: 'x');
                $this->fail('Seharusnya ditolak');
            } catch (InvalidStockQuantityException) {
                // diharapkan
            }
        }

        $this->assertSame(10, $this->stockOf($product));
        $this->assertSame(0, KoperasiStockMovement::count());
    }

    // AC-02: satuan yang bukan milik barang ditolak.
    public function test_unit_not_owned_by_product_is_rejected(): void
    {
        $product = $this->makeProduct(stock: 10);
        $kg = Unit::query()->create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $this->expectException(InvalidStockUnitException::class);

        try {
            $this->service->stockIn($product, 1, $kg, reason: 'x');
        } finally {
            $this->assertSame(10, $this->stockOf($product));
            $this->assertSame(0, KoperasiStockMovement::count());
        }
    }

    // AC-03: keluar 5 dari 20 -> 15.
    public function test_stock_out_reduces_stock_and_records_negative_movement(): void
    {
        $product = $this->makeProduct(stock: 20);

        $movement = $this->service->stockOut($product, 5, type: KoperasiStockMovement::TYPE_SALE);

        $this->assertSame(15, $this->stockOf($product));
        $this->assertSame(-5, $movement->base_quantity);
        $this->assertSame(20, $movement->stock_before);
        $this->assertSame(15, $movement->stock_after);
        $this->assertFalse($movement->isIncoming());
    }

    public function test_stock_out_in_other_unit_is_converted(): void
    {
        $product = $this->makeProduct(stock: 100, perDus: 12);

        $this->service->stockOut($product, 2, $this->unit('dus'), KoperasiStockMovement::TYPE_SALE);

        $this->assertSame(76, $this->stockOf($product));
    }

    // AC-04 / BR-10: keluar 30 dari 20 ditolak, stok tetap 20, tidak ada riwayat.
    public function test_stock_out_more_than_available_is_rejected(): void
    {
        $product = $this->makeProduct(stock: 20);

        try {
            $this->service->stockOut($product, 30, type: KoperasiStockMovement::TYPE_SALE);
            $this->fail('Seharusnya ditolak');
        } catch (InsufficientStockException $e) {
            $this->assertSame(20, $e->available);
            $this->assertSame(30, $e->requested);
        }

        $this->assertSame(20, $this->stockOf($product));
        $this->assertSame(0, KoperasiStockMovement::count());
    }

    public function test_stock_out_exactly_all_stock_is_allowed(): void
    {
        $product = $this->makeProduct(stock: 20);

        $this->service->stockOut($product, 20, type: KoperasiStockMovement::TYPE_SALE);

        $this->assertSame(0, $this->stockOf($product));
    }

    public function test_stock_out_compares_in_base_unit(): void
    {
        // 2 dus = 24 pcs > stok 20 pcs
        $product = $this->makeProduct(stock: 20, perDus: 12);

        $this->expectException(InsufficientStockException::class);

        $this->service->stockOut($product, 2, $this->unit('dus'), KoperasiStockMovement::TYPE_SALE);
    }

    public function test_reason_is_required_for_manual_types(): void
    {
        $product = $this->makeProduct(stock: 10);

        foreach ([null, '', '   '] as $reason) {
            try {
                $this->service->stockIn($product, 1, reason: $reason);
                $this->fail('manual_in tanpa alasan seharusnya ditolak');
            } catch (InvalidStockMovementException) {
            }

            try {
                $this->service->stockOut($product, 1, type: KoperasiStockMovement::TYPE_MANUAL_OUT, reason: $reason);
                $this->fail('manual_out tanpa alasan seharusnya ditolak');
            } catch (InvalidStockMovementException) {
            }
        }

        $this->assertSame(10, $this->stockOf($product));
    }

    public function test_goods_receipt_and_sale_do_not_require_reason(): void
    {
        $product = $this->makeProduct(stock: 10);

        $this->service->stockIn($product, 5, type: KoperasiStockMovement::TYPE_GOODS_RECEIPT);
        $this->service->stockOut($product, 3, type: KoperasiStockMovement::TYPE_SALE);

        $this->assertSame(12, $this->stockOf($product));
    }

    public function test_type_must_match_direction(): void
    {
        $product = $this->makeProduct(stock: 10);

        try {
            $this->service->stockIn($product, 1, type: KoperasiStockMovement::TYPE_SALE, reason: 'x');
            $this->fail('sale tidak boleh dipakai untuk barang masuk');
        } catch (InvalidStockMovementException) {
        }

        try {
            $this->service->stockOut($product, 1, type: 'ngawur', reason: 'x');
            $this->fail('jenis tidak dikenal harus ditolak');
        } catch (InvalidStockMovementException) {
        }

        $this->assertSame(10, $this->stockOf($product));
    }

    public function test_reference_is_stored_polymorphically(): void
    {
        $product = $this->makeProduct(stock: 0);
        $user = User::factory()->create(); // model apa saja sebagai contoh referensi

        $movement = $this->service->stockIn(
            $product, 4, type: KoperasiStockMovement::TYPE_GOODS_RECEIPT, reference: $user,
        );

        $this->assertSame($user->getMorphClass(), $movement->reference_type);
        $this->assertSame($user->id, $movement->reference_id);
        $this->assertTrue($movement->reference->is($user));
    }

    public function test_actor_defaults_to_authenticated_user(): void
    {
        $product = $this->makeProduct(stock: 0);
        $user = User::factory()->create();
        $this->actingAs($user);

        $movement = $this->service->stockIn($product, 1, reason: 'x');

        $this->assertSame($user->id, $movement->created_by);
    }

    public function test_inventory_row_is_created_when_missing(): void
    {
        $product = $this->makeProduct(stock: 0);
        KoperasiInventory::query()->where('koperasi_product_id', $product->id)->delete();

        $this->service->stockIn($product, 6, reason: 'x');

        $this->assertSame(6, $this->stockOf($product));
    }

    public function test_adjust_to_sets_stock_and_records_signed_difference(): void
    {
        $product = $this->makeProduct(stock: 20);

        $down = $this->service->adjustTo($product, 17, 'Hasil opname');
        $this->assertSame(-3, $down->base_quantity);
        $this->assertSame(17, $this->stockOf($product));
        $this->assertSame(KoperasiStockMovement::TYPE_STOCKTAKE_ADJUSTMENT, $down->type);

        $up = $this->service->adjustTo($product, 25, 'Hasil opname');
        $this->assertSame(8, $up->base_quantity);
        $this->assertSame(25, $this->stockOf($product));
    }

    public function test_adjust_to_same_stock_returns_null_and_records_nothing(): void
    {
        $product = $this->makeProduct(stock: 20);

        $this->assertNull($this->service->adjustTo($product, 20, 'Hasil opname'));
        $this->assertSame(0, KoperasiStockMovement::count());
    }

    public function test_adjust_to_requires_reason_and_non_negative_stock(): void
    {
        $product = $this->makeProduct(stock: 20);

        try {
            $this->service->adjustTo($product, 10);
            $this->fail('alasan wajib');
        } catch (InvalidStockMovementException) {
        }

        try {
            $this->service->adjustTo($product, -1, 'x');
            $this->fail('stok negatif ditolak');
        } catch (InvalidStockQuantityException) {
        }

        $this->assertSame(20, $this->stockOf($product));
    }

    public function test_quantity_above_storage_limit_is_rejected(): void
    {
        $product = $this->makeProduct(stock: 1, perDus: 1000);

        $this->expectException(InvalidStockQuantityException::class);

        $this->service->stockIn($product, 5_000_000, $this->unit('dus'), reason: 'x');
    }

    // Observer (mis. notifikasi stok menipis oleh Zaky) harus ikut berjalan.
    public function test_saving_inventory_fires_model_events_for_observers(): void
    {
        $product = $this->makeProduct(stock: 11, minStock: 10);
        $seen = [];
        KoperasiInventory::saved(function (KoperasiInventory $inventory) use (&$seen) {
            $seen[] = $inventory->current_stock;
        });

        $this->service->stockOut($product, 1, type: KoperasiStockMovement::TYPE_SALE);

        $this->assertSame([10], $seen);
    }

    public function test_each_change_creates_one_movement_with_consistent_chain(): void
    {
        $product = $this->makeProduct(stock: 0);

        $this->service->stockIn($product, 10, reason: 'a');
        $this->service->stockOut($product, 4, type: KoperasiStockMovement::TYPE_SALE);
        $this->service->stockIn($product, 1, $this->unit('dus'), reason: 'b');

        $rows = KoperasiStockMovement::query()->orderBy('id')->get();
        $this->assertCount(3, $rows);
        $this->assertSame([0, 10, 6], $rows->pluck('stock_before')->all());
        $this->assertSame([10, 6, 18], $rows->pluck('stock_after')->all());
        $this->assertSame(18, $this->stockOf($product));
    }
}
