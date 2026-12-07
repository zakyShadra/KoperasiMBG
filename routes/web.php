<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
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
});
