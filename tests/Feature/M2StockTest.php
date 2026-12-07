<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Notification;
use App\Models\Satuan;
use App\Models\User;
use App\Models\WarkopInventory;
use App\Models\WarkopProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M2StockTest extends TestCase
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

    public function test_barang_masuk_menambah_stok_dan_mencatat_movement(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/stok/masuk', [
            'barcode' => '899100000001',
            'jumlah' => 5,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect('/stok/riwayat');

        $this->assertSame(55, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertTrue(KoperasiStockMovement::where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)
            ->where('JENIS_PERGERAKAN', 'masuk')->where('SUMBER', 'manual')->where('JUMLAH', 5)->exists());
    }

    public function test_barang_keluar_mengurangi_stok_dan_mencatat_penjualan(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/stok/jual', [
            'nama_pembeli' => 'MBG',
            'jenis_pembeli' => 'MBG',
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 2, 'harga' => 14000]],
        ])->assertRedirect('/stok/riwayat');

        $this->assertSame(48, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame('28000.00', (string) \App\Models\KoperasiSale::first()->TOTAL_HARGA);
        $this->assertTrue(KoperasiStockMovement::where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)
            ->where('JENIS_PERGERAKAN', 'keluar')->where('SUMBER', 'penjualan')->where('JUMLAH', 2)->exists());
    }

    public function test_stok_tidak_cukup_ditolak_dan_stok_tidak_berubah(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/stok/jual', [
            'nama_pembeli' => 'MBG',
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 999, 'harga' => 14000]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame(0, \App\Models\KoperasiSale::count());
    }

    public function test_stok_menjadi_batas_minimum_memunculkan_notifikasi(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $finance = $this->user('finance@koperasi.test');

        $produk = KoperasiProduct::create([
            'ID_KATEGORI' => Kategori::first()->ID_KATEGORI,
            'ID_SATUAN' => Satuan::first()->ID_SATUAN,
            'KODE_BARANG' => 'KOP-TEST',
            'NAMA_BARANG' => 'Produk Uji Minimum',
            'HARGA_JUAL' => 1000,
        ]);
        KoperasiInventory::create([
            'ID_PRODUK_KOPERASI' => $produk->ID_PRODUK_KOPERASI,
            'STOK_SAAT_INI' => 11,
            'STOK_MINIMUM' => 10,
            'TERAKHIR_DIPERBARUI' => now(),
        ]);

        $this->actingAs($gudang)->post('/stok/jual', [
            'nama_pembeli' => 'MBG',
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $produk->ID_PRODUK_KOPERASI, 'jumlah' => 1, 'harga' => 1000]],
        ])->assertRedirect('/stok/riwayat');

        $this->assertSame(10, KoperasiInventory::find($produk->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertTrue(Notification::where('ID_USER', $finance->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'stok_menipis')
            ->where('PESAN', 'like', '%Produk Uji Minimum%')
            ->exists());
    }

    public function test_penjualan_koperasi_tidak_mengubah_stok_warkop(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $menu = WarkopProduct::create([
            'ID_KATEGORI' => Kategori::first()->ID_KATEGORI,
            'ID_SATUAN' => Satuan::first()->ID_SATUAN,
            'KODE_BARANG' => 'WRK-TEST',
            'NAMA_MENU' => 'Menu Uji Warkop',
            'HARGA_JUAL' => 5000,
            'STATUS_TERSEDIA' => true,
        ]);
        WarkopInventory::create([
            'ID_PRODUK_WARKOP' => $menu->ID_PRODUK_WARKOP,
            'STOK_SAAT_INI' => 20,
            'STOK_MINIMUM' => 5,
            'TERAKHIR_DIPERBARUI' => now(),
        ]);

        $this->actingAs($gudang)->post('/stok/jual', [
            'nama_pembeli' => 'MBG',
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 3, 'harga' => 14000]],
        ])->assertRedirect('/stok/riwayat');

        $this->assertSame(20, WarkopInventory::find($menu->ID_PRODUK_WARKOP)->STOK_SAAT_INI);
    }

    public function test_produk_baru_otomatis_dibuatkan_inventory_stok_nol(): void
    {
        $gudang = $this->user('gudang@koperasi.test');

        $this->actingAs($gudang)->post('/produk-koperasi', [
            'ID_KATEGORI' => Kategori::first()->ID_KATEGORI,
            'ID_SATUAN' => Satuan::first()->ID_SATUAN,
            'KODE_BARANG' => 'KOP-099',
            'NAMA_BARANG' => 'Produk Baru Uji',
            'HARGA_JUAL' => 9000,
            'stok_minimum' => 3,
        ])->assertRedirect('/produk-koperasi');

        $produk = KoperasiProduct::where('KODE_BARANG', 'KOP-099')->firstOrFail();
        $this->assertSame(0, $produk->inventory->STOK_SAAT_INI);
        $this->assertSame(3, $produk->inventory->STOK_MINIMUM);
    }

    public function test_finance_tidak_bisa_buka_form_barang_masuk(): void
    {
        $this->actingAs($this->user('finance@koperasi.test'))->get('/stok/masuk')->assertForbidden();
    }

    public function test_direktur_post_barang_masuk_ditolak(): void
    {
        $this->actingAs($this->user('direktur@koperasi.test'))->post('/stok/masuk', [
            'id_produk' => $this->produk('Beras')->ID_PRODUK_KOPERASI,
            'jumlah' => 1,
            'tanggal' => now()->toDateString(),
        ])->assertForbidden();
    }
}
