<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Console\ReconcileCommand;
use App\Modules\Finance\Contracts\CommissionRates;
use App\Modules\Finance\Contracts\CourierBalances;
use App\Modules\Finance\Contracts\FinanceSummary;
use App\Modules\Finance\Contracts\SellerBalances;
use App\Modules\Finance\Services\LedgerCourierBalances;
use App\Modules\Finance\Services\LedgerFinanceSummary;
use App\Modules\Finance\Services\LedgerSellerBalances;
use App\Modules\Finance\Services\Postings;
use App\Modules\Finance\Services\RuleCommissionRates;
use App\Modules\Shared\Admin\WorkQueues;
use App\Modules\Shared\Outbox\IdempotentConsumer;
use App\Modules\Shared\Outbox\OutboxMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CommissionRates::class, RuleCommissionRates::class);
        $this->app->scoped(CourierBalances::class, LedgerCourierBalances::class);
        $this->app->scoped(SellerBalances::class, LedgerSellerBalances::class);
        $this->app->bind(FinanceSummary::class, LedgerFinanceSummary::class);
    }

    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('vendor_payouts', 'finance.operate', fn () => DB::table('vendor_payouts')->whereIn('status', ['requested', 'approved'])->count());
            $q->register('driver_payouts', 'finance.operate', fn () => DB::table('driver_payouts')->where('status', 'requested')->count());
            $q->register('commission_rules', 'finance.rules', fn () => DB::table('commission_rules')->where('status', 'pending')->count());
            $q->register('finance_reconciliations', 'finance.view', fn () => DB::table('financial_reconciliations')->where('status', 'open')->count());
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([ReconcileCommand::class]);
        }

        // Business events → journal entries (FINANCE_ENGINE.md §3). Each consumer runs once per event.
        $consume = function (string $event, string $consumer, string $method) {
            Event::listen("outbox.$event", function (OutboxMessage $m) use ($consumer, $method) {
                IdempotentConsumer::once($consumer, $m, fn (OutboxMessage $m) => $this->app->make(Postings::class)->{$method}($m->payload));
            });
        };
        $consume('delivery.job_delivered', 'finance.delivery_cash', 'deliveryCash');
        $consume('orders.vendor_order_completed', 'finance.settlement', 'settlement');
        $consume('orders.refund_approved', 'finance.refund_approved', 'refundApproved');
        $consume('orders.refund_paid', 'finance.refund_paid', 'refundPaid');
        $consume('auctions.transaction_completed', 'finance.auction_commission', 'auctionCommission');
    }
}
