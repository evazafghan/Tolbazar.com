<?php

namespace App\Modules\Stars;

use App\Modules\Shared\Outbox\IdempotentConsumer;
use App\Modules\Shared\Outbox\OutboxMessage;
use App\Modules\Stars\Console\ExpireCommand;
use App\Modules\Stars\Console\ReconcileCommand;
use App\Modules\Stars\Console\ReleasePendingCommand;
use App\Modules\Stars\Contracts\StarCoupons;
use App\Modules\Stars\Services\Coupons;
use App\Modules\Stars\Services\StarEarner;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Stars, the loyalty points (STARS_ENGINE.md). Depends on Identity only; learns about purchases from events. */
final class StarsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StarCoupons::class, Coupons::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');

        // Each consumer runs once per event (IdempotentConsumer); the ledger's unique keys are a second guard.
        $consume = function (string $event, string $consumer, string $method) {
            Event::listen("outbox.$event", function (OutboxMessage $m) use ($consumer, $method) {
                IdempotentConsumer::once($consumer, $m, fn (OutboxMessage $m) => $this->app->make(StarEarner::class)->{$method}($m->payload));
            });
        };
        $consume('orders.vendor_order_completed', 'stars.purchase', 'purchaseCompleted');
        $consume('identity.user_registered', 'stars.registration', 'registered');

        if ($this->app->runningInConsole()) {
            $this->commands([ReleasePendingCommand::class, ExpireCommand::class, ReconcileCommand::class]);
        }
    }
}
