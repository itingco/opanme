<?php

use App\Http\Controllers\Checker\ScanHistoryController;
use Illuminate\Support\Facades\Route;

// Inherit the same role and menu permissions as the existing scan routes.
Route::middleware(['auth', 'role:CHECKER'])->prefix('checker')->name('checker.history.')->group(function () {
    Route::get('/history', [ScanHistoryController::class, 'index'])->name('index');
    Route::get('/history/{cycle}/scans/{scanId}/photo', [ScanHistoryController::class, 'photo'])->whereNumber('scanId')->name('photo');
});

Route::middleware(['auth', 'role:CHECKER_GUDANG'])->prefix('warehouse-legacy-checker')->name('warehouse.legacy.history.')->group(function () {
    Route::get('/history', [ScanHistoryController::class, 'index'])->name('index');
    Route::get('/history/{cycle}/scans/{scanId}/photo', [ScanHistoryController::class, 'photo'])->whereNumber('scanId')->name('photo');
});
