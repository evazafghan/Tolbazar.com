<?php

namespace App\Modules\Orders;

use App\Modules\Orders\Console\CompleteDueOrdersCommand;
use App\Modules\Orders\Console\ExpireUnacceptedOrdersCommand;
use App\Modules\Orders\Contracts\RatableOrders;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Orders\Services\DbRatableOrders;
use App\Modules\Orders\Services\EloquentVendorOrderFulfilment;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(VendorOrderFulfilment::class, EloquentVendorOrderFulfilment::class);
        $this->app->bind(RatableOrders::class, DbRatableOrders::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([ExpireUnacceptedOrdersCommand::class, CompleteDueOrdersCommand::class]);
        }
    }
}
