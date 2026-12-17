<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\BarcodeController;
use App\Http\Controllers\Admin\CycleController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ErpLookupController;
use App\Http\Controllers\Admin\RatioController;
use App\Http\Controllers\Admin\SamplingReportController;
use App\Http\Controllers\Admin\UserController;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;

use App\Http\Controllers\Checker\CheckerController;
use App\Http\Controllers\Checker\ScanController;

use App\Http\Controllers\Gerai\SamplingController;

// LABEL
use App\Http\Controllers\Label\ItemLookupController;
use App\Http\Controllers\Label\LabelController;

use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');
});


/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| ACCOUNT
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/account/password', [PasswordController::class, 'edit'])
        ->name('password.edit');

    Route::put('/account/password', [PasswordController::class, 'update'])
        ->name('password.update');
});


/*
|--------------------------------------------------------------------------
| HOME
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isAdminGerai()) {
        return redirect()->route('gerai.admin.home');
    }

    if ($user->isCheckerGerai() || $user->isLegacyGerai()) {
        return redirect()->route('gerai.checker.home');
    }

    if ($user->isAdminGudang()) {
        return redirect()->route('warehouse.admin.index');
    }

    if ($user->isCheckerGudang()) {
        return redirect()->route('warehouse.checker.index');
    }

    return redirect()->route('checker.home');
});


/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        Route::get('/', DashboardController::class)
            ->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | USER
        |--------------------------------------------------------------------------
        */

        // Setup Role & Hak Akses: Superadmin saja.
        Route::get('/menu-permissions', [\App\Http\Controllers\Admin\MenuPermissionController::class, 'index'])
            ->name('menu-permissions.index');
        Route::put('/menu-permissions', [\App\Http\Controllers\Admin\MenuPermissionController::class, 'update'])
            ->name('menu-permissions.update');
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::post('/users', [UserController::class, 'store'])
            ->name('users.store');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');


        /*
        |--------------------------------------------------------------------------
        | SAMPLING REPORT
        |--------------------------------------------------------------------------
        */

        Route::get('/sampling', [SamplingReportController::class, 'index'])
            ->name('sampling.index');

        Route::get('/sampling/export-pdf', [SamplingReportController::class, 'exportPdf'])
            ->name('sampling.pdf');


        /*
        |--------------------------------------------------------------------------
        | BARCODE
        |--------------------------------------------------------------------------
        */

        Route::get('/barcodes', [BarcodeController::class, 'index'])
            ->name('barcodes.index');

        Route::get('/barcodes/template', [BarcodeController::class, 'template'])
            ->name('barcodes.template');

        Route::get('/barcodes/export', [BarcodeController::class, 'export'])
            ->name('barcodes.export');

        Route::post('/barcodes/import', [BarcodeController::class, 'import'])
            ->name('barcodes.import');

        Route::post('/barcodes', [BarcodeController::class, 'store'])
            ->name('barcodes.store');

        Route::delete('/barcodes/{barcode}', [BarcodeController::class, 'destroy'])
            ->name('barcodes.destroy');


        /*
        |--------------------------------------------------------------------------
        | RATIO
        |--------------------------------------------------------------------------
        */

        Route::get('/ratios', [RatioController::class, 'index'])
            ->name('ratios.index');

        Route::get('/ratios/template', [RatioController::class, 'template'])
            ->name('ratios.template');

        Route::get('/ratios/export', [RatioController::class, 'export'])
            ->name('ratios.export');

        Route::post('/ratios/import', [RatioController::class, 'import'])
            ->name('ratios.import');

        Route::post('/ratios', [RatioController::class, 'store'])
            ->name('ratios.store');

        Route::delete('/ratios/{ratio}', [RatioController::class, 'destroy'])
            ->name('ratios.destroy');


        /*
        |--------------------------------------------------------------------------
        | ERP LOOKUP
        |--------------------------------------------------------------------------
        */

        Route::get('/erp/warehouses', [ErpLookupController::class, 'warehouses'])
            ->name('erp.warehouses');

        Route::get('/erp/barcode', [ErpLookupController::class, 'barcode'])
            ->name('erp.barcode');


        /*
        |--------------------------------------------------------------------------
        | STOCK OPNAME CYCLE
        |--------------------------------------------------------------------------
        */

        Route::get('/cycles', [\App\Http\Controllers\Admin\CycleListController::class, 'index'])
            ->name('cycles.index');

        Route::get('/cycles/create', [CycleController::class, 'create'])
            ->name('cycles.create');

        Route::post('/cycles', [CycleController::class, 'store'])
            ->name('cycles.store');

        Route::get('/cycles/{cycle}', [CycleController::class, 'show'])
            ->name('cycles.show');


        /*
        |--------------------------------------------------------------------------
        | ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::get('/cycles/{cycle}/assignments', [AssignmentController::class, 'edit'])
            ->name('cycles.assignments.edit');

        Route::put('/cycles/{cycle}/assignments', [AssignmentController::class, 'update'])
            ->name('cycles.assignments.update');


        /*
        |--------------------------------------------------------------------------
        | CYCLE ACTION
        |--------------------------------------------------------------------------
        */

        Route::delete('/cycles/{cycle}', \App\Http\Controllers\Admin\CycleDeleteController::class)
            ->name('cycles.destroy');

        Route::post('/cycles/{cycle}/start', [CycleController::class, 'start'])
            ->name('cycles.start');

        Route::post('/cycles/{cycle}/close', [CycleController::class, 'close'])
            ->name('cycles.close');

        Route::post('/cycles/{cycle}/retry-closing', [CycleController::class, 'retryClosing'])
            ->name('cycles.retry-closing');

        Route::post('/cycles/{cycle}/finalize', [CycleController::class, 'finalize'])
            ->name('cycles.finalize');


        /*
        |--------------------------------------------------------------------------
        | REPORT
        |--------------------------------------------------------------------------
        */

        Route::get('/cycles/{cycle}/final-report', [CycleController::class, 'finalReport'])
            ->name('cycles.final-report');

        Route::get('/cycles/{cycle}/summary/sampling-history/{warehouseId}/{itemId}', [\App\Http\Controllers\Admin\CycleSamplingItemHistoryController::class, 'show'])->name('cycles.summary.sampling-history');
        Route::get('/cycles/{cycle}/manual-photo/{scanId}', [\App\Http\Controllers\Admin\CycleSamplingItemHistoryController::class, 'photo'])->name('cycles.manual-photo');

        Route::get('/cycles/{cycle}/warehouse/{warehouseId}/scan/{scanId}/photo', [\App\Http\Controllers\Checker\CameraManualController::class, 'adminPhoto'])
            ->name('cycles.manual-photo.view');
        // Admin photo audit: scoped to cycle + warehouse + item + scan.
        Route::get('/cycles/{cycle}/warehouse/{warehouseId}/item/{itemId}/photo-evidence', [\App\Http\Controllers\Admin\CyclePhotoEvidenceController::class, 'index'])
            ->name('cycles.photo-evidence.index');
        Route::get('/cycles/{cycle}/warehouse/{warehouseId}/item/{itemId}/scan/{scanId}/photo-evidence', [\App\Http\Controllers\Admin\CyclePhotoEvidenceController::class, 'photo'])
            ->name('cycles.photo-evidence.photo');
        Route::get('/cycles/{cycle}/summary', [CycleController::class, 'summary'])
            ->name('cycles.summary');

        Route::get('/cycles/{cycle}/variance-pdf', \App\Http\Controllers\Admin\CycleVariancePdfController::class)
            ->name('cycles.variance.pdf');

        Route::get('/cycles/{cycle}/summary-export', [CycleController::class, 'exportSummary'])
            ->name('cycles.summary.export');

        Route::post('/cycles/{cycle}/summary/bulk-override', [\App\Http\Controllers\Admin\BulkCycleOverrideController::class, 'store'])
            ->can('override-cycle-qty', 'cycle')
            ->name('cycles.summary.bulk-override');


        /*
        |--------------------------------------------------------------------------
        | NON SYSTEM ITEM
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/cycles/{cycle}/summary/non-system/override',
            [CycleController::class, 'createDiscoveredOverride']
        )->can('override-cycle-qty', 'cycle')->name('cycles.summary.non-system.store');


        Route::put(
            '/cycles/{cycle}/summary/non-system/{warehouseId}/{discoveredItemId}/override',
            [CycleController::class, 'saveDiscoveredOverride']
        )->can('override-cycle-qty', 'cycle')->name('cycles.summary.non-system.override');


        Route::delete(
            '/cycles/{cycle}/summary/non-system/{warehouseId}/{discoveredItemId}/override',
            [CycleController::class, 'deleteDiscoveredOverride']
        )->can('override-cycle-qty', 'cycle')->name('cycles.summary.non-system.override.destroy');


        Route::get(
            '/cycles/{cycle}/summary/non-system/{warehouseId}/{discoveredItemId}',
            [CycleController::class, 'scanDetailNonSystem']
        )->name('cycles.scan-detail.non-system');


        /*
        |--------------------------------------------------------------------------
        | SYSTEM ITEM OVERRIDE
        |--------------------------------------------------------------------------
        */

        Route::put(
            '/cycles/{cycle}/summary/{warehouseId}/{itemId}/override',
            [CycleController::class, 'saveOverride']
        )->can('override-cycle-qty', 'cycle')->name('cycles.summary.override');


        Route::delete(
            '/cycles/{cycle}/summary/{warehouseId}/{itemId}/override',
            [CycleController::class, 'deleteOverride']
        )->can('override-cycle-qty', 'cycle')->name('cycles.summary.override.destroy');


        Route::get(
            '/cycles/{cycle}/summary/{warehouseId}/{itemId}',
            [CycleController::class, 'scanDetail']
        )->name('cycles.scan-detail');
    });


/*
|--------------------------------------------------------------------------
| CHECKER
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:CHECKER'])
    ->prefix('checker')
    ->name('checker.')
    ->group(function () {

        Route::get('/', [CheckerController::class, 'home'])
            ->name('home');

        Route::post(
            '/cycles/{cycle}/warehouses/{warehouseId}/session',
            [CheckerController::class, 'startSession']
        )->name('session.start');

        Route::get(
            '/sessions/{session}/scan',
            [CheckerController::class, 'scanPage']
        )->name('scan');

        Route::post(
            '/sessions/{session}/scan',
            [ScanController::class, 'store']
        )->name('scan.store');

        Route::post(
            '/sessions/{session}/scan/non-system',
            [ScanController::class, 'storeNonSystem']
        )->name('scan.non-system');
        Route::post('/sessions/{session}/manual-photo', [\App\Http\Controllers\Checker\CameraManualController::class, 'store'])
            ->name('camera-manual.store');
        Route::post('/sessions/{session}/camera-ai', [\App\Http\Controllers\Checker\CameraAiReadController::class, '__invoke'])
            ->name('camera-ai.read');

        Route::post('/sessions/{session}/manual-photo', [\App\Http\Controllers\Checker\ManualPhotoCountController::class, 'store'])->name('manual-photo.store');
        Route::post('/sessions/{session}/photo-read', \App\Http\Controllers\Checker\LegacyPhotoReadController::class)->name('photo.read');
    });


/*
|--------------------------------------------------------------------------
| GERAI SAMPLING - ADMIN GERAI
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:ADMIN,ADMIN_GERAI'])
    ->prefix('gerai-admin')
    ->name('gerai.admin.')
    ->group(function () {
        Route::get('/', [SamplingController::class, 'home'])->name('home');
        Route::get('/warehouses', [SamplingController::class, 'warehouses'])->name('warehouses');
        Route::post('/cycles', [SamplingController::class, 'create'])->name('create');

        // Laporan / audit Sampling Gerai Harian. ADMIN_GERAI hanya melihat gudang assignment miliknya.
        Route::get('/sampling-harian', [SamplingReportController::class, 'index'])->name('sampling.index');
        Route::get('/sampling-harian/export-pdf', [SamplingReportController::class, 'exportPdf'])->name('sampling.pdf');
    });


/*
|--------------------------------------------------------------------------
| GERAI SAMPLING - CHECKER GERAI
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:CHECKER_GERAI,GERAI'])
    ->prefix('gerai-checker')
    ->name('gerai.checker.')
    ->group(function () {
        Route::get('/', [SamplingController::class, 'checkerHome'])->name('home');
        Route::get('/sampling-harian', [SamplingController::class, 'checkerHome'])->name('daily');
        Route::post('/sampling-harian/start', [SamplingController::class, 'startDaily'])->name('daily.start');
        Route::get('/cycles/{sampleCycle}/scan', [SamplingController::class, 'scan'])->name('scan');
        Route::post('/cycles/{sampleCycle}/scan-lookup', [SamplingController::class, 'lookup'])->name('lookup');
        Route::post('/cycles/{sampleCycle}/scan-confirm', [SamplingController::class, 'confirm'])->name('confirm');
        Route::put('/cycles/{sampleCycle}/location', [SamplingController::class, 'updateLocation'])->name('location');
        Route::post('/cycles/{sampleCycle}/close', [SamplingController::class, 'close'])->name('close');
    });


/*
|--------------------------------------------------------------------------
| LABEL
|--------------------------------------------------------------------------
|
| Label digabung ke dalam aplikasi Stock Opname.
| Hanya dapat diakses oleh role ADMIN.
|
*/

Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('label')
    ->name('label.')
    ->group(function () {

        // Halaman Label
        Route::get('/', [LabelController::class, 'index'])
            ->name('index');

        // AJAX pencarian item IC_Items
        Route::get('/items', ItemLookupController::class)
            ->name('items.index');

        // Generate / Preview Label
        Route::post('/preview', [LabelController::class, 'preview'])
            ->name('preview');
    });

// Checker camera routes — V13 repair
require __DIR__.'/checker_camera_v13.php';

require __DIR__.'/checker_item_lookup_v15.php';

require __DIR__.'/checker_camera_fallback_v15.php';

require __DIR__.'/checker_camera_lookup_v20.php';
