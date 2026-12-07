<?php

namespace App\Modules\Auctions;

use App\Modules\Auctions\Console\CloseDueCommand;
use App\Modules\Auctions\Console\CompleteDueCommand;
use App\Modules\Auctions\Console\StartDueCommand;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AuctionsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([StartDueCommand::class, CloseDueCommand::class, CompleteDueCommand::class]);
        }
    }
}
