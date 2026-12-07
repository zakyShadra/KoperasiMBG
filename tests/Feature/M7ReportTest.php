<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\KoperasiProduct;
use App\Models\KoperasiSale;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Stocktake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M7ReportTest extends TestCase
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

    private function buatDraftOpname(int $fisikBeras = 45, int $fisikGula = 42): Stocktake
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

    private function buatPengajuanDisetujui(): PurchaseOrder
    {
        $gudang = $this->user('gudang@koperasi.test');
        $finance = $this->user('finance@koperasi.test');
        $manager = $this->user('manager@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/permintaan-kebutuhan', [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10]],
        ])->assertRedirect();

        $permintaan = PurchaseRequest::firstOrFail();

        $this->actingAs($gudang)->post("/permintaan-kebutuhan/{$permintaan->ID_PERMINTAAN}/submit")->assertRedirect();

        $this->actingAs($finance)->post('/pengajuan-pembelian', [
            'id_permintaan' => $permintaan->ID_PERMINTAAN,
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10, 'harga' => 12000]],
        ])->assertRedirect();

        $pengajuan = PurchaseOrder::firstOrFail();

        $this->actingAs($finance)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/submit")->assertRedirect();

        $this->actingAs($manager)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/keputusan", [
            'keputusan' => 'setuju',
            'catatan' => 'Disetujui.',
        ])->assertRedirect();

        return $pengajuan->fresh();
    }

    public function test_indeks_laporan_menampilkan_keempat_laporan(): void
    {
        $response = $this->actingAs($this->user('manager@koperasi.test'))->get('/laporan');

        $response->assertOk();
        $response->assertSee('RPT-01');
        $response->assertSee('RPT-02');
        $response->assertSee('RPT-03');
        $response->assertSee('RPT-04');
    }

    public function test_rpt01_tampil_dan_filter_menipis_benar(): void
    {
        $manager = $this->user('manager@koperasi.test');

        $response = $this->actingAs($manager)->get('/laporan/persediaan');

        $response->assertOk();
        $response->assertSee('Beras');
        $response->assertSee('Kopi Tubruk');

        $response = $this->actingAs($manager)->get('/laporan/persediaan?status=menipis');

        $response->assertOk();
        $response->assertSee('Sabun');
        $response->assertSee('Menipis');
        $response->assertDontSee('Beras');
        $response->assertDontSee('Kopi Tubruk');
    }

    public function test_rpt01_filter_pencarian_nama(): void
    {
        $response = $this->actingAs($this->user('gudang@koperasi.test'))->get('/laporan/persediaan?q=Gula');

        $response->assertOk();
        $response->assertSee('Gula');
        $response->assertDontSee('Beras');
    }

    public function test_rpt02_filter_rentang_tanggal_benar(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');
        $gula = $this->produk('Gula');

        $this->actingAs($gudang)->post('/stok/masuk', [
            'id_produk' => $beras->ID_PRODUK_KOPERASI,
            'jumlah' => 2,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($gudang)->post('/stok/masuk', [
            'id_produk' => $gula->ID_PRODUK_KOPERASI,
            'jumlah' => 3,
            'tanggal' => '2026-01-05',
        ])->assertRedirect();

        $hariIni = now()->toDateString();

        $response = $this->actingAs($this->user('manager@koperasi.test'))
            ->get("/laporan/pergerakan?dari={$hariIni}&sampai={$hariIni}");

        $response->assertOk();
        $response->assertSee('Beras');
    }

    public function test_ekspor_pergerakan_csv_mengikuti_filter_tanggal(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');
        $gula = $this->produk('Gula');

        $this->actingAs($gudang)->post('/stok/masuk', [
            'id_produk' => $beras->ID_PRODUK_KOPERASI,
            'jumlah' => 2,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($gudang)->post('/stok/masuk', [
            'id_produk' => $gula->ID_PRODUK_KOPERASI,
            'jumlah' => 3,
            'tanggal' => '2026-01-05',
        ])->assertRedirect();

        $hariIni = now()->toDateString();

        $response = $this->actingAs($this->user('manager@koperasi.test'))
            ->get("/laporan/pergerakan/ekspor?format=csv&dari={$hariIni}&sampai={$hariIni}");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $response->streamedContent();

        $this->assertStringContainsString('Beras', $isi);
        $this->assertStringNotContainsString('Gula', $isi);
    }

    public function test_ekspor_persediaan_csv_filter_menipis(): void
    {
        $response = $this->actingAs($this->user('manager@koperasi.test'))
            ->get('/laporan/persediaan/ekspor?format=csv&status=menipis');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $response->streamedContent();

        $this->assertStringContainsString('Sabun', $isi);
        $this->assertStringNotContainsString('Beras', $isi);
    }

    public function test_rpt04_ringkasan_selisih_benar(): void
    {
        $this->buatDraftOpname();

        $response = $this->actingAs($this->user('manager@koperasi.test'))->get('/laporan/opname');

        $response->assertOk();
        $response->assertSee('Total Item Selisih');
        $response->assertSee('Total Nilai Selisih');
        $response->assertSee('Rp 92.000');
        $response->assertSee('Beras');
        $response->assertSee('-5');
    }

    public function test_ekspor_keuangan_pdf_dan_csv_mengikuti_filter(): void
    {
        $finance = $this->user('finance@koperasi.test');
        $hariIni = now()->toDateString();

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'masuk',
            'tanggal_transaksi' => $hariIni,
            'nominal' => 100000,
        ])->assertRedirect();

        $this->actingAs($finance)->post('/keuangan', [
            'jenis_transaksi' => 'keluar',
            'tanggal_transaksi' => '2026-01-05',
            'nominal' => 40000,
        ])->assertRedirect();

        $response = $this->actingAs($finance)
            ->get("/laporan/keuangan/ekspor?format=pdf&dari={$hariIni}&sampai={$hariIni}");

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $response = $this->actingAs($finance)
            ->get("/laporan/keuangan/ekspor?format=csv&dari={$hariIni}&sampai={$hariIni}");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $response->streamedContent();

        $this->assertStringContainsString('100000', $isi);
        $this->assertStringNotContainsString('40000', $isi);
    }

    public function test_halaman_keuangan_menampilkan_tombol_ekspor(): void
    {
        $response = $this->actingAs($this->user('finance@koperasi.test'))->get('/laporan/keuangan');

        $response->assertOk();
        $response->assertSee('Unduh PDF');
        $response->assertSee('Unduh CSV (Excel)');
    }

    public function test_gudang_tidak_bisa_buka_rpt02_dan_rpt03(): void
    {
        $gudang = $this->user('gudang@koperasi.test');

        $this->actingAs($gudang)->get('/laporan/pergerakan')->assertForbidden();
        $this->actingAs($gudang)->get('/laporan/keuangan')->assertForbidden();
        $this->actingAs($gudang)->get('/laporan/keuangan/ekspor')->assertForbidden();
        $this->actingAs($gudang)->get('/laporan/persediaan')->assertOk();
        $this->actingAs($gudang)->get('/laporan/opname')->assertOk();
    }

    public function test_barista_tidak_bisa_buka_laporan(): void
    {
        $barista = $this->user('barista@koperasi.test');

        $this->actingAs($barista)->get('/laporan')->assertForbidden();
        $this->actingAs($barista)->get('/laporan/persediaan')->assertForbidden();
        $this->actingAs($barista)->get('/laporan/pergerakan')->assertForbidden();
        $this->actingAs($barista)->get('/laporan/keuangan')->assertForbidden();
        $this->actingAs($barista)->get('/laporan/opname')->assertForbidden();
    }

    public function test_direktur_bisa_lihat_semua_laporan_dan_menu_sidebar(): void
    {
        $direktur = $this->user('direktur@koperasi.test');

        $this->actingAs($direktur)->get('/laporan')->assertOk();
        $this->actingAs($direktur)->get('/laporan/persediaan')->assertOk();
        $this->actingAs($direktur)->get('/laporan/pergerakan')->assertOk();
        $this->actingAs($direktur)->get('/laporan/keuangan')->assertOk();
        $this->actingAs($direktur)->get('/laporan/opname')->assertOk();

        $response = $this->actingAs($direktur)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Laporan Persediaan');
        $response->assertSee('Laporan Pergerakan');
        $response->assertSee('Laporan Keuangan');
        $response->assertSee('Laporan Opname');
    }

    public function test_notifikasi_manager_untuk_penerimaan_penjualan_dan_opname(): void
    {
        $manager = $this->user('manager@koperasi.test');
        $gudang = $this->user('gudang@koperasi.test');
        $finance = $this->user('finance@koperasi.test');
        $beras = $this->produk('Beras');

        $pengajuan = $this->buatPengajuanDisetujui();

        $this->actingAs($gudang)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10]],
        ])->assertRedirect();

        $penerimaan = GoodsReceipt::firstOrFail();

        $this->assertTrue(Notification::where('ID_USER', $manager->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'penerimaan_barang')
            ->where('PESAN', 'like', '%'.$penerimaan->NOMOR_PENERIMAAN.'%')
            ->exists());

        $this->actingAs($gudang)->post('/stok/jual', [
            'nama_pembeli' => 'MBG',
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 2, 'harga' => 14000]],
        ])->assertRedirect();

        $penjualan = KoperasiSale::firstOrFail();

        $this->assertTrue(Notification::where('ID_USER', $manager->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'penjualan_koperasi')
            ->where('PESAN', 'like', '%'.$penjualan->NOMOR_PENJUALAN.'%')
            ->exists());

        $opname = $this->buatDraftOpname();

        $this->actingAs($gudang)->post("/stock-opname/{$opname->ID_OPNAME}/submit")->assertRedirect();

        $this->assertTrue(Notification::where('ID_USER', $manager->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'stocktake_diserahkan')
            ->where('PESAN', 'like', '%'.$opname->NOMOR_OPNAME.'%')
            ->exists());

        $this->actingAs($finance)->post("/stock-opname/{$opname->ID_OPNAME}/keputusan", [
            'keputusan' => 'verifikasi',
        ])->assertRedirect();

        $this->assertTrue(Notification::where('ID_USER', $manager->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'stocktake_diverifikasi')
            ->where('PESAN', 'like', '%'.$opname->NOMOR_OPNAME.'%')
            ->exists());
    }
}
