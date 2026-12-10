<?php

namespace App\Modules\Delivery;

use App\Modules\Delivery\Console\DispatchCommand;
use App\Modules\Delivery\Console\EnsureLocationPartitionsCommand;
use App\Modules\Delivery\Console\PruneLocationsCommand;
use App\Modules\Delivery\Contracts\DriverRatings;
use App\Modules\Delivery\Contracts\PlatformCouriers;
use App\Modules\Delivery\Services\DbDriverRatings;
use App\Modules\Delivery\Services\DbPlatformCouriers;
use App\Modules\Delivery\Services\DeliveryJobs;
use App\Modules\Delivery\Services\DriverLoginGuard;
use App\Modules\Delivery\Services\PlatformDeliveryQuotes;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Shared\Admin\WorkQueues;
use App\Modules\Shared\Outbox\IdempotentConsumer;
use App\Modules\Shared\Outbox\OutboxMessage;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class DeliveryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([DriverLoginGuard::class], 'identity.login_guards');
        $this->app->scoped(PlatformCouriers::class, DbPlatformCouriers::class);
        $this->app->bind(DriverRatings::class, DbDriverRatings::class);
        // Platform delivery is priced here, on top of the store's own options (DELIVERY_ENGINE.md §1).
        $this->app->extend(FulfillmentQuotes::class, fn (FulfillmentQuotes $inner, $app) => $app->make(PlatformDeliveryQuotes::class, ['inner' => $inner]));
    }

    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('drivers', 'drivers.review', fn () => DB::table('drivers')->where('status', 'pending')->count());
            $q->register('delivery_escalated', 'delivery.dispatch', fn () => DB::table('delivery_jobs')->where('mode', 'platform')->where('status', 'offering')->whereNotNull('escalated_at')->count());
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([DispatchCommand::class, EnsureLocationPartitionsCommand::class, PruneLocationsCommand::class]);
        }

        // A delivery order became ready → open its job; cancelled before pickup → end it.
        Event::listen('outbox.orders.vendor_order_status_changed', function (OutboxMessage $m) {
            IdempotentConsumer::once('delivery.jobs', $m, function (OutboxMessage $m) {
                $p = $m->payload;
                $orders = $this->app->make(VendorOrderFulfilment::class);
                $jobs = $this->app->make(DeliveryJobs::class);
                if ($p['to'] === 'ready' && $p['from'] !== 'out_for_delivery') {
                    // After a failed delivery (out_for_delivery → ready) the store decides: re-dispatch or cancel.
                    if (($o = $orders->findByUuid($p['vendor_order_uuid'])) !== null && $o->status === 'ready') {
                        $jobs->open($o);
                    }
                } elseif ($p['to'] === 'cancelled' && ($o = $orders->findByUuid($p['vendor_order_uuid'])) !== null) {
                    $jobs->cancelFor($o->id, 'vendor_order_cancelled');
                }
            });
        });
    }
}
