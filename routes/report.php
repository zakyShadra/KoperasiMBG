<?php

use App\Http\Controllers\Report\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');

    Route::get('/inventory', [ReportController::class, 'inventory'])->name('inventory');
    Route::get('/inventory/export/pdf', [ReportController::class, 'exportInventoryPdf'])->name('inventory.pdf');
    Route::get('/inventory/export/excel', [ReportController::class, 'exportInventoryExcel'])->name('inventory.excel');

    Route::get('/movements', [ReportController::class, 'movements'])->name('movements');
    Route::get('/movements/export/pdf', [ReportController::class, 'exportMovementsPdf'])->name('movements.pdf');
    Route::get('/movements/export/excel', [ReportController::class, 'exportMovementsExcel'])->name('movements.excel');

    Route::get('/financial', [ReportController::class, 'financial'])->name('financial');
    Route::get('/financial/export/pdf', [ReportController::class, 'exportFinancialPdf'])->name('financial.pdf');
    Route::get('/financial/export/excel', [ReportController::class, 'exportFinancialExcel'])->name('financial.excel');

    Route::get('/stocktakes', [ReportController::class, 'stocktakes'])->name('stocktakes');
    Route::get('/stocktakes/export/pdf', [ReportController::class, 'exportStocktakesPdf'])->name('stocktakes.pdf');
    Route::get('/stocktakes/export/excel', [ReportController::class, 'exportStocktakesExcel'])->name('stocktakes.excel');
});
