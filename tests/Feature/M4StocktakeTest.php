<?php

namespace Tests\Feature;

use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Notification;
use App\Models\Stocktake;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class M4StocktakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $email): User
    {
        return User::where('EMAIL', $email)->firstOrFail();
    }

    private function produk(string $nama): KoperasiProduct
    {
        return KoperasiProduct::where('NAMA_BARANG', $nama)->firstOrFail();
    }

    private function buatDraft(int $fisikBeras = 45, int $fisikGula = 42): Stocktake
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');
        $gula = $this->produk('Gula');

        $this->actingAs($gudang)->post('/stock-opname', [
            'tanggal' => now()->toDateString(),
            'items' => [
                ['id_produk' => $beras->ID_PRODUK_KOPERASI, 'stok_fisik' => $fisikBeras],
                ['id_produk' => $gula->ID_PRODUK_KOPERASI, 'stok_fisik' => $fisikGula],
            ],
        ])->assertRedirect();

        return Stocktake::firstOrFail();
    }

    private function buatDiserahkan(int $fisikBeras = 45, int $fisikGula = 42): Stocktake
    {
        $opname = $this->buatDraft($fisikBeras, $fisikGula);
        $gudang = $this->user('gudang@koperasi.test');

        $this->actingAs($gudang)->post("/stock-opname/{$opname->ID_OPNAME}/submit")->assertRedirect();

        return $opname->fresh();
    }

    public function test_draft_mengisi_stok_sistem_otomatis_dan_menghitung_selisih(): void
    {
        $opname = $this->buatDraft();

        $this->assertSame('draft', $opname->STATUS);
        $this->assertSame('OP-'.now()->format('Ymd').'-001', $opname->NOMOR_OPNAME);

        $beras = $opname->items()->where('ID_PRODUK_KOPERASI', $this->produk('Beras')->ID_PRODUK_KOPERASI)->firstOrFail();
        $this->assertSame(50, $beras->STOK_SISTEM);
        $this->assertSame(45, $beras->STOK_FISIK);
        $this->assertSame(-5, $beras->SELISIH);

        $gula = $opname->items()->where('ID_PRODUK_KOPERASI', $this->produk('Gula')->ID_PRODUK_KOPERASI)->firstOrFail();
        $this->assertSame(40, $gula->STOK_SISTEM);
        $this->assertSame(42, $gula->STOK_FISIK);
        $this->assertSame(2, $gula->SELISIH);
    }

    public function test_submit_mengunci_opname_dari_edit_dan_hapus(): void
    {
        $opname = $this->buatDiserahkan();
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->assertSame('diserahkan', $opname->STATUS);

        $this->actingAs($gudang)->get("/stock-opname/{$opname->ID_OPNAME}/edit")->assertRedirect();
        $this->actingAs($gudang)->put("/stock-opname/{$opname->ID_OPNAME}", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'stok_fisik' => 99]],
        ])->assertRedirect();
        $this->actingAs($gudang)->delete("/stock-opname/{$opname->ID_OPNAME}")->assertRedirect();

        $item = $opname->fresh()->items()->where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)->firstOrFail();
        $this->assertSame(45, $item->STOK_FISIK);
        $this->assertSame(-5, $item->SELISIH);
        $this->assertNotNull(Stocktake::find($opname->ID_OPNAME));
    }

    public function test_finance_verifikasi_menyesuaikan_stok_dan_mencatat_movement(): void
    {
        $opname = $this->buatDiserahkan();
        $finance = $this->user('finance@koperasi.test');
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');
        $gula = $this->produk('Gula');

        $this->actingAs($finance)->post("/stock-opname/{$opname->ID_OPNAME}/keputusan", [
            'keputusan' => 'verifikasi',
        ])->assertRedirect();

        $this->assertSame('diverifikasi', $opname->fresh()->STATUS);
        $this->assertSame($finance->ID_USER, $opname->fresh()->ID_USER_FINANCE);
        $this->assertNotNull($opname->fresh()->TANGGAL_VERIFIKASI);

        $this->assertSame(45, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame(42, KoperasiInventory::find($gula->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);

        $movementBeras = KoperasiStockMovement::where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)
            ->where('JENIS_PERGERAKAN', 'opname')->where('SUMBER', 'stocktake')->firstOrFail();
        $this->assertSame(-5, $movementBeras->JUMLAH);
        $this->assertSame(50, $movementBeras->STOK_SEBELUM);
        $this->assertSame(45, $movementBeras->STOK_SESUDAH);
        $this->assertSame($opname->ID_OPNAME, $movementBeras->REFERENSI_ID);

        $movementGula = KoperasiStockMovement::where('ID_PRODUK_KOPERASI', $gula->ID_PRODUK_KOPERASI)
            ->where('JENIS_PERGERAKAN', 'opname')->where('SUMBER', 'stocktake')->firstOrFail();
        $this->assertSame(2, $movementGula->JUMLAH);

        $this->assertTrue(Notification::where('ID_USER', $gudang->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'stocktake_diverifikasi')->exists());
    }

    public function test_finance_kembalikan_wajib_catatan_dan_gudang_tidak_bisa_edit_yang_dikembalikan(): void
    {
        $opname = $this->buatDiserahkan();
        $finance = $this->user('finance@koperasi.test');
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($finance)->post("/stock-opname/{$opname->ID_OPNAME}/keputusan", [
            'keputusan' => 'kembalikan',
        ])->assertSessionHasErrors('catatan');
        $this->assertSame('diserahkan', $opname->fresh()->STATUS);

        $this->actingAs($finance)->post("/stock-opname/{$opname->ID_OPNAME}/keputusan", [
            'keputusan' => 'kembalikan',
            'catatan' => 'Hitung ulang beras, selisih tidak wajar.',
        ])->assertRedirect();

        $opname = $opname->fresh();
        $this->assertSame('dikembalikan', $opname->STATUS);
        $this->assertSame('Hitung ulang beras, selisih tidak wajar.', $opname->CATATAN_FINANCE);
        $this->assertSame($finance->ID_USER, $opname->ID_USER_FINANCE);
        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertFalse(KoperasiStockMovement::where('JENIS_PERGERAKAN', 'opname')->exists());

        $this->actingAs($gudang)->put("/stock-opname/{$opname->ID_OPNAME}", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'stok_fisik' => 99]],
        ])->assertRedirect();

        $item = $opname->fresh()->items()->where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)->firstOrFail();
        $this->assertSame(45, $item->STOK_FISIK);

        $this->assertTrue(Notification::where('ID_USER', $gudang->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'stocktake_dikembalikan')
            ->where('PESAN', 'like', '%Hitung ulang beras%')->exists());
    }

    public function test_finance_tidak_bisa_mengubah_item_dan_gudang_tidak_bisa_memutuskan(): void
    {
        $opname = $this->buatDiserahkan();
        $finance = $this->user('finance@koperasi.test');
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($finance)->put("/stock-opname/{$opname->ID_OPNAME}", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'stok_fisik' => 1]],
        ])->assertForbidden();

        $this->actingAs($gudang)->post("/stock-opname/{$opname->ID_OPNAME}/keputusan", [
            'keputusan' => 'verifikasi',
        ])->assertForbidden();

        $item = $opname->fresh()->items()->where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)->firstOrFail();
        $this->assertSame(45, $item->STOK_FISIK);
        $this->assertSame('diserahkan', $opname->fresh()->STATUS);
    }

    public function test_command_pengingat_hanya_jumat_dan_hanya_sekali(): void
    {
        $gudang = $this->user('gudang@koperasi.test');

        Carbon::setTestNow(Carbon::parse('2026-12-03 08:00'));
        Artisan::call('opname:ingatkan');
        $this->assertFalse(Notification::where('JENIS_NOTIFIKASI', 'pengingat_opname')->exists());

        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00'));
        Artisan::call('opname:ingatkan');
        $this->assertSame(1, Notification::where('ID_USER', $gudang->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'pengingat_opname')->count());

        Artisan::call('opname:ingatkan');
        $this->assertSame(1, Notification::where('ID_USER', $gudang->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'pengingat_opname')->count());
    }
}
