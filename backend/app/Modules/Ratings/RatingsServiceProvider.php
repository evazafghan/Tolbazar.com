<?php

namespace App\Modules\Ratings;

use App\Modules\Ratings\Console\RecomputeCommand;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Ratings, the 1–5 feedback on stores and drivers (RATING_SYSTEM.md). Not Stars: no dependency either way. */
final class RatingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([RecomputeCommand::class]);
        }
    }
}
