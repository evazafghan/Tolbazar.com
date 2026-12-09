<?php

namespace App\Modules\Orders;

use App\Modules\Orders\Console\CompleteDueOrdersCommand;
use App\Modules\Orders\Console\ExpireUnacceptedOrdersCommand;
use App\Modules\Orders\Contracts\RatableOrders;
use App\Modules\Orders\Contracts\SalesAnalytics;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Orders\Services\DbRatableOrders;
use App\Modules\Orders\Services\DbSalesAnalytics;
use App\Modules\Orders\Services\EloquentVendorOrderFulfilment;
use App\Modules\Shared\Admin\WorkQueues;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(VendorOrderFulfilment::class, EloquentVendorOrderFulfilment::class);
        $this->app->bind(RatableOrders::class, DbRatableOrders::class);
        $this->app->bind(SalesAnalytics::class, DbSalesAnalytics::class);
    }

    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('refunds', 'refunds.approve', fn () => DB::table('refunds')->whereIn('status', ['requested', 'approved'])->count());
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([ExpireUnacceptedOrdersCommand::class, CompleteDueOrdersCommand::class]);
        }
    }
}
