<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class M1FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_berhasil_dan_redirect_dashboard(): void
    {
        $response = $this->post('/login', ['email' => 'manager@koperasi.test', 'password' => 'koperasi123']);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_barista_redirect_ke_pesanan(): void
    {
        $response = $this->post('/login', ['email' => 'barista@koperasi.test', 'password' => 'koperasi123']);

        $response->assertRedirect('/barista/pesanan');
        $this->assertAuthenticated();
    }

    public function test_login_gagal_ditolak(): void
    {
        $response = $this->post('/login', ['email' => 'manager@koperasi.test', 'password' => 'salah']);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_bisa_dibuka_setelah_login(): void
    {
        $manager = User::where('EMAIL', 'manager@koperasi.test')->first();

        $this->actingAs($manager)->get('/dashboard')->assertOk();
    }

    public function test_dashboard_tanpa_login_redirect_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_gudang_tidak_bisa_akses_route_barista(): void
    {
        $gudang = User::where('EMAIL', 'gudang@koperasi.test')->first();

        $this->actingAs($gudang)->get('/barista/pesanan')->assertForbidden();
    }

    public function test_direktur_post_ditolak_readonly(): void
    {
        $direktur = User::where('EMAIL', 'direktur@koperasi.test')->first();

        $notifikasi = Notification::create([
            'ID_USER' => $direktur->ID_USER,
            'JENIS_NOTIFIKASI' => 'info',
            'JUDUL' => 'Uji readonly',
            'STATUS_BACA' => 0,
            'TANGGAL' => now(),
        ]);

        $this->actingAs($direktur)
            ->post("/notifikasi/{$notifikasi->ID_NOTIFIKASI}/baca")
            ->assertForbidden();
    }

    public function test_migrate_seed_membuat_26_tabel_dan_5_user_demo(): void
    {
        $tables = [
            'ROLE', 'USER', 'KATEGORI', 'SATUAN', 'KOPERASI_PRODUCT', 'WARKOP_PRODUCT',
            'KOPERASI_INVENTORY', 'WARKOP_INVENTORY', 'PURCHASE_REQUEST', 'PURCHASE_REQUEST_ITEM',
            'PURCHASE_ORDER', 'PURCHASE_ORDER_ITEM', 'GOODS_RECEIPT', 'GOODS_RECEIPT_ITEM',
            'STOCKTAKE', 'STOCKTAKE_ITEM', 'KOPERASI_STOCK_MOVEMENT', 'WARKOP_STOCK_MOVEMENT',
            'WARKOP_TABLE', 'WARKOP_ORDER', 'WARKOP_ORDER_ITEM', 'PAYMENT',
            'KOPERASI_SALE', 'KOPERASI_SALE_ITEM', 'FINANCIAL_TRANSACTION', 'NOTIFICATION',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada.");
        }

        $this->assertSame(6, Role::count());
        $this->assertSame(5, User::count());
    }
}
