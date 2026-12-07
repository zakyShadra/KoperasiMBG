<?php

namespace Tests\Feature;

use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Models\WarkopInventory;
use App\Models\WarkopOrder;
use App\Models\WarkopProduct;
use App\Models\WarkopStockMovement;
use App\Models\WarkopTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M5WarkopTest extends TestCase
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

    private function menu(string $nama): WarkopProduct
    {
        return WarkopProduct::where('NAMA_MENU', $nama)->firstOrFail();
    }

    private function meja(): WarkopTable
    {
        return WarkopTable::where('KODE_QR', 'MEJA-01')->firstOrFail();
    }

    private function pesanDineIn(array $overrides = []): array
    {
        $kopi = $this->menu('Kopi Tubruk');

        return array_merge([
            'id_meja' => $this->meja()->ID_MEJA,
            'nama_pelanggan' => 'Pelanggan Uji',
            'metode_pembayaran' => 'QRIS',
            'items' => [['id_produk' => $kopi->ID_PRODUK_WARKOP, 'jumlah' => 2]],
        ], $overrides);
    }

    public function test_katalog_publik_bisa_dibuka_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Kopi Tubruk')->assertSee('Meja 1');
    }

    public function test_katalog_bisa_difilter_per_kategori(): void
    {
        $minuman = $this->menu('Kopi Tubruk')->ID_KATEGORI;

        $this->get('/?kategori='.$minuman)->assertOk()->assertSee('Kopi Tubruk')->assertDontSee('Indomie Goreng');
    }

    public function test_halaman_meja_menampilkan_form_pesan(): void
    {
        $this->get('/warkop/meja/MEJA-01')->assertOk()->assertSee('Meja 1')->assertSee('Nama Pelanggan');
    }

    public function test_meja_tidak_dikenal_menampilkan_404(): void
    {
        $this->get('/warkop/meja/MEJA-99')->assertNotFound();
    }

    public function test_pesan_dine_in_tanpa_login_tercatat_dan_muncul_di_board(): void
    {
        $kopi = $this->menu('Kopi Tubruk');
        $beras = KoperasiProduct::where('NAMA_BARANG', 'Beras')->firstOrFail();

        $this->post('/warkop/pesan', $this->pesanDineIn())->assertRedirect();

        $order = WarkopOrder::firstOrFail();
        $this->assertSame('dine-in', $order->SUMBER_PESANAN);
        $this->assertSame('baru', $order->STATUS);
        $this->assertSame('Pelanggan Uji', $order->NAMA_PELANGGAN);
        $this->assertSame($this->meja()->ID_MEJA, $order->ID_MEJA);
        $this->assertSame('16000.00', (string) $order->TOTAL_HARGA);
        $this->assertSame(1, $order->items()->count());

        $payment = Payment::where('ID_PESANAN', $order->ID_PESANAN)->firstOrFail();
        $this->assertSame('QRIS', $payment->METODE_PEMBAYARAN);
        $this->assertSame('lunas', $payment->STATUS);
        $this->assertSame('16000.00', (string) $payment->JUMLAH_BAYAR);

        $this->assertSame(38, WarkopInventory::find($kopi->ID_PRODUK_WARKOP)->STOK_SAAT_INI);
        $this->assertTrue(WarkopStockMovement::where('ID_PRODUK_WARKOP', $kopi->ID_PRODUK_WARKOP)
            ->where('JENIS_PERGERAKAN', 'keluar')->where('SUMBER', 'warkop_order')->where('JUMLAH', 2)->exists());
        $this->assertSame(50, KoperasiInventory::find($beras->ID_PRODUK_KOPERASI)->STOK_SAAT_INI);

        $barista = $this->user('barista@koperasi.test');
        $this->assertTrue(Notification::where('ID_USER', $barista->ID_USER)
            ->where('JENIS_NOTIFIKASI', 'pesanan_baru')
            ->where('PESAN', 'like', '%'.$order->NOMOR_PESANAN.'%')->exists());

        $this->get('/warkop/pesanan/'.$order->ID_PESANAN)->assertOk()->assertSee($order->NOMOR_PESANAN)->assertSee('16.000');

        $this->actingAs($barista)->get('/barista/pesanan')->assertOk()->assertSee($order->NOMOR_PESANAN)->assertSee('Pelanggan Uji');
    }

    public function test_pesan_manual_walk_in_mencatat_pembayaran(): void
    {
        $kopi = $this->menu('Kopi Tubruk');
        $barista = $this->user('barista@koperasi.test');

        $this->actingAs($barista)->post('/barista/pesanan', [
            'sumber' => 'walk-in',
            'nama_pelanggan' => 'Pembeli Langsung',
            'metode_pembayaran' => 'tunai',
            'items' => [['id_produk' => $kopi->ID_PRODUK_WARKOP, 'jumlah' => 1]],
        ])->assertRedirect();

        $order = WarkopOrder::firstOrFail();
        $this->assertSame('walk-in', $order->SUMBER_PESANAN);
        $this->assertSame($barista->ID_USER, $order->ID_USER_BARISTA);
        $this->assertNull($order->ID_MEJA);
        $this->assertSame('tunai', Payment::where('ID_PESANAN', $order->ID_PESANAN)->firstOrFail()->METODE_PEMBAYARAN);
        $this->assertSame(39, WarkopInventory::find($kopi->ID_PRODUK_WARKOP)->STOK_SAAT_INI);
    }

    public function test_pesan_manual_shopeefood_tanpa_nama_dan_tanpa_pembayaran(): void
    {
        $kopi = $this->menu('Kopi Tubruk');

        $this->actingAs($this->user('barista@koperasi.test'))->post('/barista/pesanan', [
            'sumber' => 'ShopeeFood',
            'items' => [['id_produk' => $kopi->ID_PRODUK_WARKOP, 'jumlah' => 3]],
        ])->assertRedirect();

        $order = WarkopOrder::firstOrFail();
        $this->assertSame('ShopeeFood', $order->SUMBER_PESANAN);
        $this->assertNull($order->NAMA_PELANGGAN);
        $this->assertSame(0, Payment::where('ID_PESANAN', $order->ID_PESANAN)->count());
        $this->assertSame(37, WarkopInventory::find($kopi->ID_PRODUK_WARKOP)->STOK_SAAT_INI);
    }

    public function test_stok_tidak_cukup_ditolak_dan_stok_tidak_berubah(): void
    {
        $kopi = $this->menu('Kopi Tubruk');

        $this->post('/warkop/pesan', $this->pesanDineIn([
            'items' => [['id_produk' => $kopi->ID_PRODUK_WARKOP, 'jumlah' => 999]],
        ]))->assertSessionHasErrors('items');

        $this->assertSame(0, WarkopOrder::count());
        $this->assertSame(40, WarkopInventory::find($kopi->ID_PRODUK_WARKOP)->STOK_SAAT_INI);
    }

    public function test_barista_ubah_status_baru_ke_diproses_lalu_selesai(): void
    {
        $this->post('/warkop/pesan', $this->pesanDineIn())->assertRedirect();
        $order = WarkopOrder::firstOrFail();
        $barista = $this->user('barista@koperasi.test');

        $this->actingAs($barista)->patch('/barista/pesanan/'.$order->ID_PESANAN.'/status', ['status' => 'diproses'])->assertRedirect();
        $this->assertSame('diproses', $order->fresh()->STATUS);

        $this->actingAs($barista)->patch('/barista/pesanan/'.$order->ID_PESANAN.'/status', ['status' => 'selesai'])->assertRedirect();
        $this->assertSame('selesai', $order->fresh()->STATUS);

        $this->actingAs($barista)->patch('/barista/pesanan/'.$order->ID_PESANAN.'/status', ['status' => 'diproses'])->assertSessionHasErrors('status');
        $this->assertSame('selesai', $order->fresh()->STATUS);
    }

    public function test_batalkan_pesanan_mengembalikan_stok(): void
    {
        $kopi = $this->menu('Kopi Tubruk');
        $this->post('/warkop/pesan', $this->pesanDineIn())->assertRedirect();
        $order = WarkopOrder::firstOrFail();
        $this->assertSame(38, WarkopInventory::find($kopi->ID_PRODUK_WARKOP)->STOK_SAAT_INI);

        $this->actingAs($this->user('barista@koperasi.test'))
            ->post('/barista/pesanan/'.$order->ID_PESANAN.'/batal')->assertRedirect();

        $this->assertSame('dibatalkan', $order->fresh()->STATUS);
        $this->assertSame(40, WarkopInventory::find($kopi->ID_PRODUK_WARKOP)->STOK_SAAT_INI);
        $this->assertTrue(WarkopStockMovement::where('ID_PRODUK_WARKOP', $kopi->ID_PRODUK_WARKOP)
            ->where('JENIS_PERGERAKAN', 'masuk')->where('SUMBER', 'pembatalan')->where('JUMLAH', 2)->exists());
    }

    public function test_guest_tidak_bisa_buka_board_barista(): void
    {
        $this->get('/barista/pesanan')->assertRedirect('/login');
        $this->get('/barista/meja')->assertRedirect('/login');
    }

    public function test_gudang_tidak_bisa_buka_board_barista(): void
    {
        $this->actingAs($this->user('gudang@koperasi.test'))->get('/barista/pesanan')->assertForbidden();
    }

    public function test_manager_boleh_lihat_board_tapi_tidak_bisa_ubah_status(): void
    {
        $this->post('/warkop/pesan', $this->pesanDineIn())->assertRedirect();
        $order = WarkopOrder::firstOrFail();
        $manager = $this->user('manager@koperasi.test');

        $this->actingAs($manager)->get('/barista/pesanan')->assertOk();
        $this->actingAs($manager)->get('/barista/pesanan/'.$order->ID_PESANAN)->assertOk();
        $this->actingAs($manager)->patch('/barista/pesanan/'.$order->ID_PESANAN.'/status', ['status' => 'diproses'])->assertForbidden();
    }

    public function test_daftar_meja_menampilkan_tautan_meja(): void
    {
        $this->actingAs($this->user('barista@koperasi.test'))->get('/barista/meja')
            ->assertOk()->assertSee('MEJA-01')->assertSee('/warkop/meja/MEJA-01');
    }
}
