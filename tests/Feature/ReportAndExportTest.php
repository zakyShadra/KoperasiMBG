<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->setAttribute('role', $role);

        return $user;
    }

    public function test_report_role_authorization_matches_access_matrix(): void
    {
        $director = $this->makeUserWithRole('director');
        $manager = $this->makeUserWithRole('manager');
        $finance = $this->makeUserWithRole('finance');
        $gudang = $this->makeUserWithRole('gudang');

        // RPT-01: Director, Manager, Gudang boleh; Finance ditolak 403
        $this->actingAs($director)->get(route('reports.inventory'))->assertOk();
        $this->actingAs($manager)->get(route('reports.inventory'))->assertOk();
        $this->actingAs($gudang)->get(route('reports.inventory'))->assertOk();
        $this->actingAs($finance)->get(route('reports.inventory'))->assertForbidden();
        $this->actingAs($finance)->get(route('reports.inventory.pdf'))->assertForbidden();

        // RPT-02 & RPT-03: Director, Manager, Finance boleh; Gudang ditolak 403
        $this->actingAs($director)->get(route('reports.movements'))->assertOk();
        $this->actingAs($manager)->get(route('reports.movements'))->assertOk();
        $this->actingAs($finance)->get(route('reports.movements'))->assertOk();
        $this->actingAs($gudang)->get(route('reports.movements'))->assertForbidden();
        $this->actingAs($gudang)->get(route('reports.movements.excel'))->assertForbidden();

        $this->actingAs($director)->get(route('reports.financial'))->assertOk();
        $this->actingAs($finance)->get(route('reports.financial'))->assertOk();
        $this->actingAs($gudang)->get(route('reports.financial'))->assertForbidden();

        // RPT-04: Semua 4 role boleh
        $this->actingAs($director)->get(route('reports.stocktakes'))->assertOk();
        $this->actingAs($manager)->get(route('reports.stocktakes'))->assertOk();
        $this->actingAs($finance)->get(route('reports.stocktakes'))->assertOk();
        $this->actingAs($gudang)->get(route('reports.stocktakes'))->assertOk();
    }

    public function test_rpt01_inventory_filters_and_exports_pdf_and_excel(): void
    {
        $manager = $this->makeUserWithRole('manager');
        $catA = Category::create(['name' => 'Bahan Pokok']);
        $catB = Category::create(['name' => 'Minuman']);
        $kg = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $low = KoperasiProduct::create([
            'category_id' => $catA->id,
            'base_unit_id' => $kg->id,
            'sku' => 'RPT-LOW',
            'name' => 'Beras Menipis',
            'min_stock' => 20,
        ]);
        KoperasiInventory::create(['koperasi_product_id' => $low->id, 'current_stock' => 5]);

        $safe = KoperasiProduct::create([
            'category_id' => $catB->id,
            'base_unit_id' => $kg->id,
            'sku' => 'RPT-SAFE',
            'name' => 'Susu Aman',
            'min_stock' => 10,
        ]);
        KoperasiInventory::create(['koperasi_product_id' => $safe->id, 'current_stock' => 100]);

        $this->actingAs($manager)
            ->get(route('reports.inventory', ['stock_status' => 'low']))
            ->assertOk()
            ->assertSee('Beras Menipis')
            ->assertDontSee('Susu Aman');

        $pdfResponse = $this->actingAs($manager)
            ->get(route('reports.inventory.pdf', ['stock_status' => 'low']));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $excelResponse = $this->actingAs($manager)
            ->get(route('reports.inventory.excel', ['stock_status' => 'low']));
        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('content-type')
        );
    }

    public function test_rpt02_movements_and_rpt04_stocktakes_filter_and_export(): void
    {
        $finance = $this->makeUserWithRole('finance');
        $cat = Category::create(['name' => 'Bumbu']);
        $pcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $product = KoperasiProduct::create([
            'category_id' => $cat->id,
            'base_unit_id' => $pcs->id,
            'sku' => 'RPT-MOV',
            'name' => 'Kecap Uji',
            'min_stock' => 5,
        ]);
        KoperasiInventory::create(['koperasi_product_id' => $product->id, 'current_stock' => 15]);

        KoperasiStockMovement::create([
            'koperasi_product_id' => $product->id,
            'type' => KoperasiStockMovement::TYPE_MANUAL_IN,
            'quantity' => 15,
            'unit_id' => $pcs->id,
            'conversion_factor' => 1,
            'base_quantity' => 15,
            'stock_before' => 0,
            'stock_after' => 15,
            'reason' => 'Stok awal uji',
            'created_by' => $finance->id,
            'moved_at' => '2026-12-20 10:00:00',
        ]);

        // Filter tanggal yang cocok
        $this->actingAs($finance)
            ->get(route('reports.movements', ['date_from' => '2026-12-19', 'date_to' => '2026-12-21']))
            ->assertOk()
            ->assertSee('Kecap Uji');

        // Filter tanggal di luar rentang tidak menampilkan data
        $this->actingAs($finance)
            ->get(route('reports.movements', ['date_from' => '2026-12-25', 'date_to' => '2026-12-30']))
            ->assertOk()
            ->assertDontSee('Stok awal uji')
            ->assertSee('Tidak ada riwayat pergerakan stok sesuai filter.');

        $this->actingAs($finance)
            ->get(route('reports.movements.pdf', ['date_from' => '2026-12-19', 'date_to' => '2026-12-21']))
            ->assertOk();

        $this->actingAs($finance)
            ->get(route('reports.movements.excel', ['date_from' => '2026-12-19', 'date_to' => '2026-12-21']))
            ->assertOk();

        // RPT-03 Financial graceful export
        $this->actingAs($finance)->get(route('reports.financial.pdf'))->assertOk();
        $this->actingAs($finance)->get(route('reports.financial.excel'))->assertOk();

        // RPT-04 Stocktake filter & export
        $stocktake = Stocktake::create([
            'code' => 'SO-RPT-001',
            'opname_date' => '2026-12-29',
            'status' => Stocktake::STATUS_VERIFIED,
            'created_by' => $finance->id,
            'verified_by' => $finance->id,
        ]);

        StocktakeItem::create([
            'stocktake_id' => $stocktake->id,
            'koperasi_product_id' => $product->id,
            'system_stock' => 15,
            'physical_stock' => 14,
            'difference' => -1,
        ]);

        $this->actingAs($finance)
            ->get(route('reports.stocktakes', ['status' => Stocktake::STATUS_VERIFIED]))
            ->assertOk()
            ->assertSee('SO-RPT-001');

        $this->actingAs($finance)
            ->get(route('reports.stocktakes.pdf', ['status' => Stocktake::STATUS_VERIFIED]))
            ->assertOk();

        $this->actingAs($finance)
            ->get(route('reports.stocktakes.excel', ['status' => Stocktake::STATUS_VERIFIED]))
            ->assertOk();
    }
}
