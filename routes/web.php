<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KoperasiProductController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\WarkopProductController;
use App\Models\Notification;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'direktur.readonly'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/barista/pesanan', function () {
        return redirect()->route('dashboard');
    })->middleware('role:barista')->name('barista.pesanan');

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
});
