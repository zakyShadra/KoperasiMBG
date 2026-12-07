<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M3PurchaseTest extends TestCase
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

    private function buatPermintaanDiajukan(): PurchaseRequest
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/permintaan-kebutuhan', [
            'tanggal' => now()->toDateString(),
            'catatan' => 'Stok menipis',
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10, 'keterangan' => 'Untuk MBG']],
        ])->assertRedirect();

        $permintaan = PurchaseRequest::firstOrFail();

        $this->actingAs($gudang)->post("/permintaan-kebutuhan/{$permintaan->ID_PERMINTAAN}/submit")->assertRedirect();

        return $permintaan->fresh();
    }

    private function buatPengajuanMenunggu(): PurchaseOrder
    {
        $permintaan = $this->buatPermintaanDiajukan();
        $finance = $this->user('finance@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($finance)->post('/pengajuan-pembelian', [
            'id_permintaan' => $permintaan->ID_PERMINTAAN,
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10, 'harga' => 12000]],
        ])->assertRedirect();

        $pengajuan = PurchaseOrder::firstOrFail();

        $this->actingAs($finance)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/submit")->assertRedirect();

        return $pengajuan->fresh();
    }

    private function buatPengajuanDisetujui(int $jumlah = 10): PurchaseOrder
    {
        $pengajuan = $this->buatPengajuanMenunggu();
        $manager = $this->user('manager@koperasi.test');

        $this->actingAs($manager)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/keputusan", [
            'keputusan' => 'setuju',
            'catatan' => 'Disetujui.',
        ])->assertRedirect();

        return $pengajuan->fresh();
    }

    public function test_permintaan_gudang_tercatat_dan_bisa_diajukan(): void
    {
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post('/permintaan-kebutuhan', [
            'tanggal' => now()->toDateString(),
            'catatan' => 'Stok menipis',
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10, 'keterangan' => 'Untuk MBG']],
        ])->assertRedirect();

        $permintaan = PurchaseRequest::firstOrFail();
        $this->assertSame($gudang->ID_USER, $permintaan->ID_USER_GUDANG);
        $this->assertSame('draft', $permintaan->STATUS);
        $this->assertSame('PR-'.now()->format('Ymd').'-001', $permintaan->NOMOR_PERMINTAAN);
        $this->assertSame(10, $permintaan->items()->first()->JUMLAH_DIMINTA);

        $this->actingAs($gudang)->post("/permintaan-kebutuhan/{$permintaan->ID_PERMINTAAN}/submit")->assertRedirect();

        $this->assertSame('diajukan', $permintaan->fresh()->STATUS);
    }

    public function test_pengajuan_dari_permintaan_disubmit_menjadi_menunggu_persetujuan(): void
    {
        $permintaan = $this->buatPermintaanDiajukan();
        $finance = $this->user('finance@koperasi.test');
        $manager = $this->user('manager@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($finance)->post('/pengajuan-pembelian', [
            'id_permintaan' => $permintaan->ID_PERMINTAAN,
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 10, 'harga' => 12000]],
        ])->assertRedirect();

        $pengajuan = PurchaseOrder::firstOrFail();
        $this->assertSame('draft', $pengajuan->STATUS);
        $this->assertSame($finance->ID_USER, $pengajuan->ID_USER_FINANCE);
        $this->assertSame($permintaan->ID_PERMINTAAN, $pengajuan->ID_PERMINTAAN);
        $this->assertSame('PO-'.now()->format('Ymd').'-001', $pengajuan->NOMOR_PENGAJUAN);
        $this->assertSame('120000.00', (string) $pengajuan->items()->first()->SUBTOTAL);
        $this->assertSame('diproses', $permintaan->fresh()->STATUS);

        $this->actingAs($finance)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/submit")->assertRedirect();

        $this->assertSame('menunggu persetujuan', $pengajuan->fresh()->STATUS);
        $this->assertTrue(Notification::where('ID_USER', $manager->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'pengajuan_pembelian')
            ->where('PESAN', 'like', '%'.$pengajuan->NOMOR_PENGAJUAN.'%')
            ->exists());
    }

    public function test_pengajuan_mandiri_tanpa_permintaan_bisa_dibuat(): void
    {
        $finance = $this->user('finance@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($finance)->post('/pengajuan-pembelian', [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 5, 'harga' => 12000]],
        ])->assertRedirect();

        $pengajuan = PurchaseOrder::firstOrFail();
        $this->assertNull($pengajuan->ID_PERMINTAAN);
        $this->assertSame('draft', $pengajuan->STATUS);
    }

    public function test_goods_receipt_sebelum_disetujui_ditolak_dan_stok_tidak_berubah(): void
    {
        $pengajuan = $this->buatPengajuanMenunggu();
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 5]],
        ])->assertSessionHasErrors('status');

        $this->assertSame(0, GoodsReceipt::count());
        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame('menunggu persetujuan', $pengajuan->fresh()->STATUS);
    }

    public function test_manager_setujui_lalu_goods_receipt_sebagian_dan_penuh(): void
    {
        $pengajuan = $this->buatPengajuanDisetujui(10);
        $gudang = $this->user('gudang@koperasi.test');
        $finance = $this->user('finance@koperasi.test');
        $beras = $this->produk('Beras');

        $this->assertSame('disetujui', $pengajuan->STATUS);
        $this->assertSame($this->user('manager@koperasi.test')->ID_USER, $pengajuan->ID_USER_MANAGER);
        $this->assertNotNull($pengajuan->TANGGAL_KEPUTUSAN);
        $this->assertTrue(Notification::where('ID_USER', $finance->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'keputusan_pembelian')
            ->where('PESAN', 'like', '%disetujui%')
            ->exists());
        $this->assertTrue(Notification::where('ID_USER', $gudang->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'keputusan_pembelian')
            ->where('PESAN', 'like', '%disetujui%')
            ->exists());

        $this->actingAs($gudang)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['barcode' => '899100000001', 'jumlah' => 4]],
        ])->assertRedirect();

        $this->assertSame(54, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame('dalam pemenuhan', $pengajuan->fresh()->STATUS);
        $this->assertSame('GR-'.now()->format('Ymd').'-001', GoodsReceipt::first()->NOMOR_PENERIMAAN);
        $this->assertTrue(KoperasiStockMovement::where('ID_PRODUK_KOPERASI', $beras->ID_PRODUK_KOPERASI)
            ->where('JENIS_PERGERAKAN', 'masuk')->where('SUMBER', 'goods_receipt')->where('JUMLAH', 4)->exists());

        $this->actingAs($gudang)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 6]],
        ])->assertRedirect();

        $this->assertSame(60, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame('selesai', $pengajuan->fresh()->STATUS);
        $this->assertSame('selesai', $pengajuan->fresh()->request->STATUS);
    }

    public function test_manager_tolak_lalu_goods_receipt_ditolak(): void
    {
        $pengajuan = $this->buatPengajuanMenunggu();
        $manager = $this->user('manager@koperasi.test');
        $gudang = $this->user('gudang@koperasi.test');
        $finance = $this->user('finance@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($manager)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/keputusan", [
            'keputusan' => 'tolak',
            'catatan' => 'Harga terlalu mahal.',
        ])->assertRedirect();

        $pengajuan = $pengajuan->fresh();
        $this->assertSame('ditolak', $pengajuan->STATUS);
        $this->assertSame($manager->ID_USER, $pengajuan->ID_USER_MANAGER);
        $this->assertSame('Harga terlalu mahal.', $pengajuan->CATATAN_KEPUTUSAN);
        $this->assertTrue(Notification::where('ID_USER', $finance->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'keputusan_pembelian')
            ->where('PESAN', 'like', '%ditolak%')
            ->exists());

        $this->actingAs($manager)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/keputusan", [
            'keputusan' => 'setuju',
        ])->assertSessionHasErrors('status');

        $this->assertSame('ditolak', $pengajuan->fresh()->STATUS);

        $this->actingAs($gudang)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 5]],
        ])->assertSessionHasErrors('status');

        $this->assertSame(0, GoodsReceipt::count());
        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
    }

    public function test_terima_melebihi_sisa_ditolak(): void
    {
        $pengajuan = $this->buatPengajuanDisetujui(10);
        $gudang = $this->user('gudang@koperasi.test');
        $beras = $this->produk('Beras');

        $this->actingAs($gudang)->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 11]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, GoodsReceipt::count());
        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);
        $this->assertSame('disetujui', $pengajuan->fresh()->STATUS);
    }

    public function test_gudang_dan_finance_tidak_bisa_approve(): void
    {
        $pengajuan = $this->buatPengajuanMenunggu();

        $this->actingAs($this->user('gudang@koperasi.test'))->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/keputusan", [
            'keputusan' => 'setuju',
        ])->assertForbidden();

        $this->actingAs($this->user('finance@koperasi.test'))->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/keputusan", [
            'keputusan' => 'setuju',
        ])->assertForbidden();

        $this->assertSame('menunggu persetujuan', $pengajuan->fresh()->STATUS);
    }

    public function test_gudang_tidak_bisa_buat_pengajuan_dan_finance_tidak_bisa_terima_barang(): void
    {
        $pengajuan = $this->buatPengajuanDisetujui(10);
        $beras = $this->produk('Beras');

        $this->actingAs($this->user('gudang@koperasi.test'))->post('/pengajuan-pembelian', [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 1, 'harga' => 12000]],
        ])->assertForbidden();

        $this->actingAs($this->user('finance@koperasi.test'))->post("/pengajuan-pembelian/{$pengajuan->ID_PENGAJUAN}/penerimaan", [
            'tanggal' => now()->toDateString(),
            'items' => [['id_produk' => $beras->ID_PRODUK_KOPERASI, 'jumlah' => 1]],
        ])->assertForbidden();
    }
}
