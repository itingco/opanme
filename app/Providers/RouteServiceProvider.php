<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        $this->routes(function (): void {
            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            // Additional routes for the Warehouse Sampling module.
            Route::middleware('web')
                ->group(base_path('routes/warehouse_sampling.php'));

            Route::middleware('web')
                ->group(base_path('routes/checker_history.php'));

            // Same access rules and menu permission as other admin cycle reports.
            Route::middleware(['web', 'auth', 'role:ADMIN'])
                ->get('/admin/cycles/{cycle}/scan-detail-export', \App\Http\Controllers\Admin\CycleScanExportController::class)
                ->name('admin.cycles.scan-detail.export');
        });
    }
}
