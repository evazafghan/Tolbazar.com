<?php

namespace App\Modules\Cart;

use App\Modules\Cart\Console\PruneGuestCartsCommand;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CartServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([PruneGuestCartsCommand::class]);
        }
    }
}
