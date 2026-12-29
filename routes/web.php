<?php

use App\Http\Controllers\Gudang\StockInController;
use App\Http\Controllers\Gudang\StockMovementController;
use App\Http\Controllers\Gudang\StockOutController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Stok gudang (DEV-03).
// TODO (DEV-01): tambahkan middleware auth + role setelah login dan role tersedia.
Route::prefix('gudang/stok')->name('gudang.stok.')->group(function () {
    Route::get('masuk', [StockInController::class, 'create'])->name('masuk.create');
    Route::post('masuk', [StockInController::class, 'store'])->name('masuk.store');
    Route::get('keluar', [StockOutController::class, 'create'])->name('keluar.create');
    Route::post('keluar', [StockOutController::class, 'store'])->name('keluar.store');
    Route::get('riwayat', [StockMovementController::class, 'index'])->name('riwayat');
});
