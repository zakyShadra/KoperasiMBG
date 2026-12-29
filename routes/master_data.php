<?php

use App\Http\Controllers\MasterData\CategoryController;
use App\Http\Controllers\MasterData\KoperasiProductController;
use App\Http\Controllers\MasterData\UnitController;
use Illuminate\Support\Facades\Route;

Route::prefix('master-data')->group(function () {
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('units', UnitController::class)->except(['show']);
    Route::resource('products', KoperasiProductController::class);
    Route::patch('products/{product}/min-stock', [KoperasiProductController::class, 'updateMinStock'])
        ->name('products.min-stock.update');
});
