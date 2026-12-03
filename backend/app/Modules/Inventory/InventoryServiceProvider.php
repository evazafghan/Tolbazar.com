<?php

namespace App\Modules\Inventory;

use App\Modules\Inventory\Console\ExpireReservationsCommand;
use App\Modules\Inventory\Contracts\OfferPricing;
use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Services\PriceQuoter;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StockLedger::class, StockService::class);
        $this->app->bind(OfferPricing::class, PriceQuoter::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([ExpireReservationsCommand::class]);
        }
    }
}
