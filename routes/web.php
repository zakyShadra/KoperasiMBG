<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BaristaOrderController;
use App\Http\Controllers\BaristaTableController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialTransactionController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KoperasiProductController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StocktakeController;
use App\Http\Controllers\WarkopController;
use App\Http\Controllers\WarkopProductController;
use App\Models\Notification;
use Illuminate\Support\Facades\Route;

Route::get('/', [WarkopController::class, 'index'])->name('warkop.katalog');

Route::get('/warkop/meja/{kodeQr}', [WarkopController::class, 'meja'])->name('warkop.meja');
Route::post('/warkop/pesan', [WarkopController::class, 'pesan'])->name('warkop.pesan');
Route::get('/warkop/pesanan/{pesanan}', [WarkopController::class, 'konfirmasi'])->name('warkop.pesanan.konfirmasi');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'direktur.readonly'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:barista')->group(function () {
        Route::get('/barista/pesanan/manual', [BaristaOrderController::class, 'create'])->name('barista.pesanan.create');
        Route::post('/barista/pesanan', [BaristaOrderController::class, 'store'])->name('barista.pesanan.store');
        Route::patch('/barista/pesanan/{pesanan}/status', [BaristaOrderController::class, 'updateStatus'])->name('barista.pesanan.status');
        Route::post('/barista/pesanan/{pesanan}/batal', [BaristaOrderController::class, 'cancel'])->name('barista.pesanan.batal');
    });

    Route::middleware('role:barista,manager,direktur')->group(function () {
        Route::get('/barista/pesanan', [BaristaOrderController::class, 'index'])->name('barista.pesanan');
        Route::get('/barista/pesanan/{pesanan}', [BaristaOrderController::class, 'show'])->name('barista.pesanan.show');
        Route::get('/barista/meja', [BaristaTableController::class, 'index'])->name('barista.meja');
    });

    Route::post('/notifikasi/{notifikasi}/baca', function (Notification $notifikasi) {
        abort_unless($notifikasi->ID_USER === auth()->id(), 403);
        $notifikasi->update(['STATUS_BACA' => 1]);

        return back();
    })->name('notifikasi.baca');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');

    Route::middleware('role:gudang,manager,direktur,finance')->group(function () {
        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::get('/satuan', [SatuanController::class, 'index'])->name('satuan.index');
        Route::get('/produk-koperasi', [KoperasiProductController::class, 'index'])->name('produk-koperasi.index');
        Route::get('/produk-warkop', [WarkopProductController::class, 'index'])->name('produk-warkop.index');
        Route::get('/stok/riwayat', [StockController::class, 'riwayat'])->name('stok.riwayat');
        Route::get('/stok/penjualan/{penjualan}', [StockController::class, 'showPenjualan'])->name('stok.penjualan.show');
    });

    Route::middleware('role:gudang')->group(function () {
        Route::get('/kategori/create', [KategoriController::class, 'create'])->name('kategori.create');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::get('/kategori/{kategori}/edit', [KategoriController::class, 'edit'])->name('kategori.edit');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

        Route::get('/satuan/create', [SatuanController::class, 'create'])->name('satuan.create');
        Route::post('/satuan', [SatuanController::class, 'store'])->name('satuan.store');
        Route::get('/satuan/{satuan}/edit', [SatuanController::class, 'edit'])->name('satuan.edit');
        Route::put('/satuan/{satuan}', [SatuanController::class, 'update'])->name('satuan.update');
        Route::delete('/satuan/{satuan}', [SatuanController::class, 'destroy'])->name('satuan.destroy');

        Route::get('/produk-koperasi/create', [KoperasiProductController::class, 'create'])->name('produk-koperasi.create');
        Route::post('/produk-koperasi', [KoperasiProductController::class, 'store'])->name('produk-koperasi.store');
        Route::get('/produk-koperasi/{produkKoperasi}/edit', [KoperasiProductController::class, 'edit'])->name('produk-koperasi.edit');
        Route::put('/produk-koperasi/{produkKoperasi}', [KoperasiProductController::class, 'update'])->name('produk-koperasi.update');
        Route::delete('/produk-koperasi/{produkKoperasi}', [KoperasiProductController::class, 'destroy'])->name('produk-koperasi.destroy');

        Route::get('/produk-warkop/create', [WarkopProductController::class, 'create'])->name('produk-warkop.create');
        Route::post('/produk-warkop', [WarkopProductController::class, 'store'])->name('produk-warkop.store');
        Route::get('/produk-warkop/{produkWarkop}/edit', [WarkopProductController::class, 'edit'])->name('produk-warkop.edit');
        Route::put('/produk-warkop/{produkWarkop}', [WarkopProductController::class, 'update'])->name('produk-warkop.update');
        Route::delete('/produk-warkop/{produkWarkop}', [WarkopProductController::class, 'destroy'])->name('produk-warkop.destroy');

        Route::get('/stok/masuk', [StockController::class, 'createMasuk'])->name('stok.masuk.create');
        Route::post('/stok/masuk', [StockController::class, 'storeMasuk'])->name('stok.masuk.store');
        Route::get('/stok/jual', [StockController::class, 'createJual'])->name('stok.jual.create');
        Route::post('/stok/jual', [StockController::class, 'storeJual'])->name('stok.jual.store');
    });

    Route::middleware('role:manager,gudang')->group(function () {
        Route::patch('/produk-koperasi/{produkKoperasi}/stok-minimum', [KoperasiProductController::class, 'updateMinimum'])->name('produk-koperasi.minimum');
        Route::patch('/produk-warkop/{produkWarkop}/stok-minimum', [WarkopProductController::class, 'updateMinimum'])->name('produk-warkop.minimum');
    });

    Route::middleware('role:gudang')->group(function () {
        Route::get('/stock-opname/create', [StocktakeController::class, 'create'])->name('stock-opname.create');
        Route::post('/stock-opname', [StocktakeController::class, 'store'])->name('stock-opname.store');
        Route::get('/stock-opname/{opname}/edit', [StocktakeController::class, 'edit'])->name('stock-opname.edit');
        Route::put('/stock-opname/{opname}', [StocktakeController::class, 'update'])->name('stock-opname.update');
        Route::delete('/stock-opname/{opname}', [StocktakeController::class, 'destroy'])->name('stock-opname.destroy');
        Route::post('/stock-opname/{opname}/submit', [StocktakeController::class, 'submit'])->name('stock-opname.submit');
    });

    Route::middleware('role:finance')->group(function () {
        Route::get('/verifikasi-opname', [StocktakeController::class, 'verify'])->name('verifikasi-opname.index');
        Route::post('/stock-opname/{opname}/keputusan', [StocktakeController::class, 'decide'])->name('stock-opname.decide');
    });

    Route::middleware('role:gudang,manager,direktur,finance')->group(function () {
        Route::get('/stock-opname', [StocktakeController::class, 'index'])->name('stock-opname.index');
        Route::get('/stock-opname/{opname}', [StocktakeController::class, 'show'])->name('stock-opname.show');
    });

    Route::middleware('role:gudang')->group(function () {
        Route::get('/permintaan-kebutuhan/create', [PurchaseRequestController::class, 'create'])->name('permintaan-kebutuhan.create');
        Route::post('/permintaan-kebutuhan', [PurchaseRequestController::class, 'store'])->name('permintaan-kebutuhan.store');
        Route::post('/permintaan-kebutuhan/{permintaan}/submit', [PurchaseRequestController::class, 'submit'])->name('permintaan-kebutuhan.submit');

        Route::get('/pengajuan-pembelian/{pengajuan}/penerimaan/create', [GoodsReceiptController::class, 'create'])->name('penerimaan-barang.create');
        Route::post('/pengajuan-pembelian/{pengajuan}/penerimaan', [GoodsReceiptController::class, 'store'])->name('penerimaan-barang.store');
    });

    Route::middleware('role:finance')->group(function () {
        Route::get('/pengajuan-pembelian/create', [PurchaseOrderController::class, 'create'])->name('pengajuan-pembelian.create');
        Route::post('/pengajuan-pembelian', [PurchaseOrderController::class, 'store'])->name('pengajuan-pembelian.store');
        Route::post('/pengajuan-pembelian/{pengajuan}/submit', [PurchaseOrderController::class, 'submit'])->name('pengajuan-pembelian.submit');
    });

    Route::middleware('role:manager')->group(function () {
        Route::get('/persetujuan-pembelian', [PurchaseOrderController::class, 'approval'])->name('pengajuan-pembelian.approval');
        Route::post('/pengajuan-pembelian/{pengajuan}/keputusan', [PurchaseOrderController::class, 'decide'])->name('pengajuan-pembelian.decide');
    });

    Route::middleware('role:finance')->group(function () {
        Route::get('/keuangan/create', [FinancialTransactionController::class, 'create'])->name('keuangan.create');
        Route::post('/keuangan', [FinancialTransactionController::class, 'store'])->name('keuangan.store');
    });

    Route::middleware('role:finance,manager,direktur')->group(function () {
        Route::get('/keuangan', [FinancialTransactionController::class, 'index'])->name('keuangan.index');
        Route::get('/keuangan/{transaksi}', [FinancialTransactionController::class, 'show'])->name('keuangan.show');
        Route::get('/laporan/keuangan', [FinancialTransactionController::class, 'laporan'])->name('laporan.keuangan');
        Route::get('/laporan/keuangan/ekspor', [FinancialTransactionController::class, 'ekspor'])->name('laporan.keuangan.ekspor');
    });

    Route::middleware('role:direktur,manager,finance,gudang')->group(function () {
        Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/opname', [ReportController::class, 'opname'])->name('laporan.opname');
        Route::get('/laporan/opname/ekspor', [ReportController::class, 'opnameEkspor'])->name('laporan.opname.ekspor');
    });

    Route::middleware('role:direktur,manager,gudang')->group(function () {
        Route::get('/laporan/persediaan', [ReportController::class, 'persediaan'])->name('laporan.persediaan');
        Route::get('/laporan/persediaan/ekspor', [ReportController::class, 'persediaanEkspor'])->name('laporan.persediaan.ekspor');
    });

    Route::middleware('role:direktur,manager,finance')->group(function () {
        Route::get('/laporan/pergerakan', [ReportController::class, 'pergerakan'])->name('laporan.pergerakan');
        Route::get('/laporan/pergerakan/ekspor', [ReportController::class, 'pergerakanEkspor'])->name('laporan.pergerakan.ekspor');
    });

    Route::middleware('role:gudang,manager,direktur,finance')->group(function () {
        Route::get('/permintaan-kebutuhan', [PurchaseRequestController::class, 'index'])->name('permintaan-kebutuhan.index');
        Route::get('/permintaan-kebutuhan/{permintaan}', [PurchaseRequestController::class, 'show'])->name('permintaan-kebutuhan.show');
        Route::get('/pengajuan-pembelian', [PurchaseOrderController::class, 'index'])->name('pengajuan-pembelian.index');
        Route::get('/pengajuan-pembelian/{pengajuan}', [PurchaseOrderController::class, 'show'])->name('pengajuan-pembelian.show');
    });
});
