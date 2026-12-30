<?php

namespace Tests\Feature\Stock;

use App\Models\KoperasiStockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockPagesTest extends TestCase
{
    use RefreshDatabase;
    use StockTestHelpers;

    public function test_pages_render(): void
    {
        $this->makeProduct(stock: 5);

        $this->get(route('gudang.stok.masuk.create'))->assertOk()->assertSee('Catat barang masuk');
        $this->get(route('gudang.stok.keluar.create'))->assertOk()->assertSee('Catat barang keluar');
        $this->get(route('gudang.stok.riwayat'))->assertOk()->assertSee('Belum ada pergerakan stok');
    }

    // AC-01 lewat form
    public function test_stock_in_form_adds_stock_in_base_unit(): void
    {
        $product = $this->makeProduct(stock: 0, perDus: 12);

        $this->actingAs(User::factory()->create())
            ->post(route('gudang.stok.masuk.store'), [
                'koperasi_product_id' => $product->id,
                'unit_id' => $this->unit('dus')->id,
                'quantity' => 10,
                'reason' => 'Hibah',
            ])
            ->assertRedirect(route('gudang.stok.riwayat'))
            ->assertSessionHas('status');

        $this->assertSame(120, $this->stockOf($product));
        $this->assertDatabaseHas('koperasi_stock_movements', [
            'koperasi_product_id' => $product->id,
            'type' => 'manual_in',
            'base_quantity' => 120,
        ]);
    }

    // AC-02 lewat form
    public function test_stock_in_form_rejects_invalid_input(): void
    {
        $product = $this->makeProduct(stock: 10);

        $this->post(route('gudang.stok.masuk.store'), [
            'koperasi_product_id' => $product->id,
            'quantity' => 0,
            'reason' => '',
        ])->assertSessionHasErrors(['quantity', 'reason']);

        $this->post(route('gudang.stok.masuk.store'), [
            'koperasi_product_id' => $product->id,
            'quantity' => -4,
            'reason' => 'x',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(10, $this->stockOf($product));
        $this->assertSame(0, KoperasiStockMovement::count());
    }

    public function test_stock_in_form_rejects_unit_of_other_product(): void
    {
        $product = $this->makeProduct(stock: 10);
        $other = Unit::query()->create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $this->post(route('gudang.stok.masuk.store'), [
            'koperasi_product_id' => $product->id,
            'unit_id' => $other->id,
            'quantity' => 1,
            'reason' => 'x',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(10, $this->stockOf($product));
    }

    // AC-03 lewat form
    public function test_stock_out_form_reduces_stock(): void
    {
        $product = $this->makeProduct(stock: 20);

        $this->post(route('gudang.stok.keluar.store'), [
            'koperasi_product_id' => $product->id,
            'quantity' => 5,
            'type' => 'sale',
        ])->assertRedirect(route('gudang.stok.riwayat'));

        $this->assertSame(15, $this->stockOf($product));
    }

    // AC-04 lewat form
    public function test_stock_out_form_rejects_more_than_stock(): void
    {
        $product = $this->makeProduct(stock: 20);

        $this->post(route('gudang.stok.keluar.store'), [
            'koperasi_product_id' => $product->id,
            'quantity' => 30,
            'type' => 'sale',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(20, $this->stockOf($product));
        $this->assertSame(0, KoperasiStockMovement::count());
    }

    public function test_stock_out_other_requires_reason_but_sale_does_not(): void
    {
        $product = $this->makeProduct(stock: 20);

        $this->post(route('gudang.stok.keluar.store'), [
            'koperasi_product_id' => $product->id,
            'quantity' => 1,
            'type' => 'manual_out',
        ])->assertSessionHasErrors('reason');

        $this->post(route('gudang.stok.keluar.store'), [
            'koperasi_product_id' => $product->id,
            'quantity' => 1,
            'type' => 'manual_out',
            'reason' => 'Rusak',
        ])->assertSessionHasNoErrors();

        $this->assertSame(19, $this->stockOf($product));
    }

    public function test_stock_out_form_does_not_accept_incoming_or_unknown_type(): void
    {
        $product = $this->makeProduct(stock: 20);

        foreach (['manual_in', 'goods_receipt', 'ngawur'] as $type) {
            $this->post(route('gudang.stok.keluar.store'), [
                'koperasi_product_id' => $product->id,
                'quantity' => 1,
                'type' => $type,
                'reason' => 'x',
            ])->assertSessionHasErrors('type');
        }

        $this->assertSame(20, $this->stockOf($product));
    }

    // AC-22: pencarian, filter, dan pagination riwayat
    public function test_history_search_filter_and_pagination(): void
    {
        $service = new StockService;
        $beras = $this->makeProduct(stock: 0, name: 'Beras Medium');
        $susu = $this->makeProduct(stock: 0, name: 'Susu UHT');

        $service->stockIn($beras, 5, reason: 'a');
        $service->stockIn($susu, 5, reason: 'b');
        $service->stockOut($susu, 1, type: KoperasiStockMovement::TYPE_SALE);

        $this->get(route('gudang.stok.riwayat', ['q' => 'Beras']))
            ->assertOk()->assertSee('Beras Medium')->assertDontSee('Susu UHT');

        $this->get(route('gudang.stok.riwayat', ['type' => 'sale']))
            ->assertOk()->assertSee('Penjualan MBG')->assertDontSee('Beras Medium');

        $this->get(route('gudang.stok.riwayat', ['type' => 'ngawur']))
            ->assertSessionHasErrors('type');

        $this->get(route('gudang.stok.riwayat', ['from' => '2999-01-01']))
            ->assertOk()->assertSee('Belum ada pergerakan stok');

        for ($i = 0; $i < 20; $i++) {
            $service->stockIn($beras, 1, reason: 'bulk');
        }
        $this->get(route('gudang.stok.riwayat', ['q' => 'Beras', 'page' => 2]))
            ->assertOk()->assertSee('page=1', false);
    }
}
