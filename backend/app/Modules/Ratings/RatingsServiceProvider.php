<?php

namespace App\Modules\Ratings;

use App\Modules\Ratings\Console\RecomputeCommand;
use App\Modules\Shared\Admin\WorkQueues;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Ratings, the 1–5 feedback on stores and drivers (RATING_SYSTEM.md). Not Stars: no dependency either way. */
final class RatingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('ratings_held', 'ratings.moderate', fn () => DB::table('ratings')->where('status', 'pending_moderation')->count());
            $q->register('rating_reports', 'ratings.moderate', fn () => DB::table('rating_reports')->where('status', 'open')->distinct()->count('rating_id'));
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([RecomputeCommand::class]);
        }
    }
}
