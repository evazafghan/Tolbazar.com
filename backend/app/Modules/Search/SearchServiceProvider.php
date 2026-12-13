<?php

namespace App\Modules\Search;

use App\Modules\Search\Console\RefreshDiscountsCommand;
use App\Modules\Search\Console\ReindexCommand;
use App\Modules\Search\Contracts\OfferListings;
use App\Modules\Search\Engines\ArrayEngine;
use App\Modules\Search\Engines\DatabaseEngine;
use App\Modules\Search\Engines\MeilisearchEngine;
use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Search\Services\ListingPresenter;
use App\Modules\Search\Services\SearchProjector;
use App\Modules\Shared\Outbox\OutboxMessage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use LogicException;

final class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OfferListings::class, ListingPresenter::class);
        $this->app->singleton(SearchEngine::class, function ($app) {
            $driver = (string) config('tolbazar.search.driver');
            if ($driver === 'array' && $app->environment('production')) {
                throw new LogicException('The array search driver is for tests only and is refused in production.');
            }

            return match ($driver) {
                'meilisearch' => new MeilisearchEngine(config('tolbazar.search.index_prefix').'offers'),
                'database' => new DatabaseEngine,
                'array' => new ArrayEngine,
                default => throw new InvalidArgumentException("Unknown search driver [{$driver}]."),
            };
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        // Per client address; behind the edge proxy and the web apps that is the visitor's (TRUSTED_PROXIES).
        RateLimiter::for('browse', fn (Request $request) => Limit::perMinute((int) config('tolbazar.search.browse_per_minute'))
            ->by('browse|'.$request->ip()));
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        foreach (array_keys(SearchProjector::EVENTS) as $event) {
            Event::listen('outbox.'.$event, fn (OutboxMessage $m) => $this->app->make(SearchProjector::class)->handle($event, $m));
        }
        if ($this->app->runningInConsole()) {
            $this->commands([ReindexCommand::class, RefreshDiscountsCommand::class]);
        }
    }
}
