<?php

namespace Tests\Feature;

use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Stocktake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M8IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('EMAIL', $email)->firstOrFail();
    }

    private function produk(string $nama): KoperasiProduct
    {
        return KoperasiProduct::where('NAMA_BARANG', $nama)->firstOrFail();
    }

    public function test_ac14_filter_jenis_bertahan_di_tautan_pagination(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        for ($i = 0; $i < 16; $i++) {
            KoperasiStockMovement::create([
                'ID_PRODUK_KOPERASI' => $beras->ID_PRODUK_KOPERASI,
                'ID_USER' => $gudang->ID_USER,
                'JENIS_PERGERAKAN' => 'masuk',
                'JUMLAH' => 1,
                'STOK_SEBELUM' => 50,
                'STOK_SESUDAH' => 51,
                'SUMBER' => 'manual',
                'TANGGAL' => now(),
            ]);
        }

        $this->actingAs($gudang)->get('/stok/riwayat?jenis=masuk')
            ->assertOk()
            ->assertSee('jenis=masuk&amp;page=2', false);
    }

    public function test_ac08_opname_dikembalikan_bisa_dibuat_ulang_oleh_gudang(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $finance = $this->user('finance@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/stock-opname', [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'stok_fisik' => 45]],
        ])->assertRedirect();

        $opname = Stocktake::firstOrFail();
        $this->actingAs($gudang)->post("/stock-opname/{$opname->ID_OPNAME}/submit")->assertRedirect();

        $this->actingAs($finance)->post("/stock-opname/{$opname->ID_OPNAME}/keputusan", [
            'keputusan' => 'kembalikan',
            'catatan' => 'Hitung ulang, selisih tidak wajar.',
        ])->assertRedirect();
        $this->assertSame('dikembalikan', $opname->fresh()->STATUS);

        $this->actingAs($gudang)->post('/stock-opname', [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'stok_fisik' => 48]],
        ])->assertRedirect();

        $this->assertSame(2, Stocktake::count());
        $baru = Stocktake::latest('ID_OPNAME')->firstOrFail();
        $this->assertSame('draft', $baru->STATUS);
        $this->assertSame(48, $baru->items()->firstOrFail()->STOK_FISIK);

        $this->actingAs($gudang)->post("/stock-opname/{$baru->ID_OPNAME}/submit")->assertRedirect();
        $this->assertSame('diserahkan', $baru->fresh()->STATUS);

        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
    }
}
