<?php

namespace App\Modules\Vendor;

use App\Modules\Shared\Admin\WorkQueues;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use App\Modules\Vendor\Contracts\StoreRatings;
use App\Modules\Vendor\Contracts\VendorTenancy;
use App\Modules\Vendor\Services\DbStoreRatings;
use App\Modules\Vendor\Services\EloquentVendorTenancy;
use App\Modules\Vendor\Services\StoreFulfillmentQuotes;
use App\Modules\Vendor\Services\VendorLoginGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class VendorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VendorTenancy::class, EloquentVendorTenancy::class);
        $this->app->bind(FulfillmentQuotes::class, StoreFulfillmentQuotes::class);
        $this->app->bind(StoreRatings::class, DbStoreRatings::class);
        $this->app->tag([VendorLoginGuard::class], 'identity.login_guards');
    }

    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('businesses', 'businesses.review', fn () => DB::table('businesses')->where('status', 'pending_review')->count());
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
    }
}
