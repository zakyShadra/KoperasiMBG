<?php

use App\Http\Controllers\Stocktake\StocktakeController;
use Illuminate\Support\Facades\Route;

Route::prefix('stocktakes')->name('stocktakes.')->group(function () {
    Route::get('/', [StocktakeController::class, 'index'])->name('index');
    Route::get('/create', [StocktakeController::class, 'create'])->name('create');
    Route::post('/', [StocktakeController::class, 'store'])->name('store');
    Route::get('/{stocktake}', [StocktakeController::class, 'show'])->name('show');
    Route::get('/{stocktake}/edit', [StocktakeController::class, 'edit'])->name('edit');
    Route::put('/{stocktake}', [StocktakeController::class, 'update'])->name('update');
    Route::post('/{stocktake}/submit', [StocktakeController::class, 'submit'])->name('submit');
    Route::post('/{stocktake}/verify', [StocktakeController::class, 'verify'])->name('verify');
    Route::post('/{stocktake}/return', [StocktakeController::class, 'returnToGudang'])->name('return');
    Route::post('/{stocktake}/revise', [StocktakeController::class, 'revise'])->name('revise');
});
