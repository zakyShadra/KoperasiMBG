<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiSale;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M6FinanceTest extends TestCase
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

    private function buatPenjualan(): KoperasiSale
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/stok/jual', [
            'nama_pembeli' => 'MBG',
            'jenis_pembeli' => 'MBG',
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 2, 'harga' => 14000]],
        ])->assertRedirect('/stok/riwayat');

        return KoperasiSale::firstOrFail();
    }

    private function buatPengajuanDisetujui(): PurchaseOrder
    {
        return PurchaseOrder::create([
            'ID_USER_FINANCE' => $this->user('finance@koperasi.test')->ID_USER,
            'NOMOR_PENGAJUAN' => 'PO-'.now()->format('Ymd').'-001',
            'TANGGAL_PENGAJUAN' => now()->toDateString(),
            'STATUS' => 'disetujui',
        ]);
    }

    public function test_finance_mencatat_uang_masuk_tertambat_penjualan_tanpa_mengubah_stok(): void
    {
        $penjualan = $this->buatPenjualan();
        $beras = $this->produk('Beras');
        $finance = $this->user('finance@koperasi.test');

        $this->assertSame(48, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'masuk',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 28000,
            'keterangan' => 'Pembayaran MBG',
            'id_penjualan' => $penjualan->ID_PENJUALAN,
        ])->assertRedirect();

        $transaksi = FinancialTransaction::firstOrFail();

        $this->assertSame('masuk', $transaksi->JENIS_TRANSAKSI);
        $this->assertSame($penjualan->ID_PENJUALAN, $transaksi->ID_PENJUALAN);
        $this->assertNull($transaksi->ID_PENGAJUAN);
        $this->assertSame($finance->ID_USER, $transaksi->ID_USER_FINANCE);
        $this->assertSame('28000.00', (string) $transaksi->NOMINAL);
        $this->assertSame(48, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
    }

    public function test_finance_mencatat_uang_keluar_tertambat_pengajuan(): void
    {
        $pengajuan = $this->buatPengajuanDisetujui();
        $finance = $this->user('finance@koperasi.test');

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'keluar',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 120000,
            'keterangan' => 'Bayar supplier',
            'id_pengajuan' => $pengajuan->ID_PENGAJUAN,
        ])->assertRedirect();

        $transaksi = FinancialTransaction::firstOrFail();

        $this->assertSame('keluar', $transaksi->JENIS_TRANSAKSI);
        $this->assertSame($pengajuan->ID_PENGAJUAN, $transaksi->ID_PENGAJUAN);
        $this->assertNull($transaksi->ID_PENJUALAN);
        $this->assertSame($finance->ID_USER, $transaksi->ID_USER_FINANCE);
    }

    public function test_dua_referensi_sekaligus_ditolak(): void
    {
        $penjualan = $this->buatPenjualan();
        $pengajuan = $this->buatPengajuanDisetujui();
        $finance = $this->user('finance@koperasi.test');

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'masuk',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 10000,
            'id_penjualan' => $penjualan->ID_PENJUALAN,
            'id_pengajuan' => $pengajuan->ID_PENGAJUAN,
        ])->assertSessionHasErrors('id_pengajuan');

        $this->assertSame(0, FinancialTransaction::count());
    }

    public function test_nominal_nol_atau_negatif_ditolak(): void
    {
        $finance = $this->user('finance@koperasi.test');

        foreach ([0, -100] as $nominal) {
            $this->actingAs($finance)->post('/keuangan', [
                'jenis_transaksi' => 'masuk',
                'tanggal_transaksi' => now()->toDateString(),
                'nominal' => $nominal,
            ])->assertSessionHasErrors('nominal');
        }

        $this->assertSame(0, FinancialTransaction::count());
    }

    public function test_gudang_tidak_bisa_buka_form_transaksi(): void
    {
        $gudang = $this->user('gudang@koperasi.test');

        $this->actingAs($gudang)->get('/keuangan/create')->assertForbidden();
        $this->actingAs($gudang)->get('/keuangan')->assertForbidden();
        $this->actingAs($gudang)->post('/keuangan', [
            'jenis_transaksi' => 'masuk',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 10000,
        ])->assertForbidden();
    }

    public function test_ringkasan_laporan_keuangan_benar(): void
    {
        $finance = $this->user('finance@koperasi.test');

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'masuk',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 100000,
        ])->assertRedirect();

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'keluar',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 40000,
        ])->assertRedirect();

        $response = $this->actingAs($finance)->get('/laporan/keuangan');

        $response->assertOk();
        $response->assertSee('Rp 100.000');
        $response->assertSee('Rp 40.000');
        $response->assertSee('Rp 60.000');
    }

    public function test_direktur_bisa_lihat_laporan_tapi_post_ditolak(): void
    {
        $direktur = $this->user('direktur@koperasi.test');

        $this->actingAs($direktur)->get('/laporan/keuangan')->assertOk();
        $this->actingAs($direktur)->get('/keuangan')->assertOk();

        $this->actingAs($direktur)->post('/keuangan', [
            'jenis_transaksi' => 'masuk',
            'tanggal_transaksi' => now()->toDateString(),
            'nominal' => 10000,
        ])->assertForbidden();

        $this->assertSame(0, FinancialTransaction::count());
    }
}
