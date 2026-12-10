<?php

namespace App\Modules\Verticals;

use App\Modules\Verticals\Contracts\VerticalDetails;
use App\Modules\Verticals\Services\DbVerticalDetails;
use Illuminate\Support\ServiceProvider;

/** Real estate, vehicles and handicrafts details on products and auctions (RATING_SYSTEM.md Part B). */
final class VerticalsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VerticalDetails::class, DbVerticalDetails::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
    }
}
