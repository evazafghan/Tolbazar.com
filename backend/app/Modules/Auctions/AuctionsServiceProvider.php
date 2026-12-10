<?php

namespace App\Modules\Auctions;

use App\Modules\Auctions\Console\CloseDueCommand;
use App\Modules\Auctions\Console\CompleteDueCommand;
use App\Modules\Auctions\Console\StartDueCommand;
use App\Modules\Shared\Admin\WorkQueues;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AuctionsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('auctions', 'auctions.moderate', fn () => DB::table('auctions')->where('status', 'pending_review')->count());
            $q->register('auction_disputes', 'auctions.moderate', fn () => DB::table('auction_disputes')->where('status', 'open')->count());
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([StartDueCommand::class, CloseDueCommand::class, CompleteDueCommand::class]);
        }
    }
}
