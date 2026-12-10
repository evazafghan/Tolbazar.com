<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Contracts\FinanceSummary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class LedgerFinanceSummary implements FinanceSummary
{
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        // Natural-sign flow of the accounts matching a code pattern, for lines posted in the period.
        $flow = function (string $like, string $type) use ($from, $to): int {
            $raw = (int) DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
                ->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')
                ->where('a.code', 'like', $like)->where('e.posted_at', '>=', $from)->where('e.posted_at', '<', $to)
                ->sum(DB::raw('l.debit_amount - l.credit_amount'));

            return Account::naturalFor($type, $raw);
        };
        // Current natural-sign balance of the accounts matching a code pattern.
        $balance = function (string $like, string $type): int {
            $raw = (int) DB::table('ledger_accounts as a')->join('account_balances as b', 'b.ledger_account_id', '=', 'a.id')
                ->where('a.code', 'like', $like)->sum('b.balance');

            return Account::naturalFor($type, $raw);
        };

        $entries = DB::table('journal_entries')->where('posted_at', '>=', $from)->where('posted_at', '<', $to)
            ->selectRaw('entry_type, COUNT(*)::int AS n')->groupBy('entry_type')->orderBy('entry_type')
            ->pluck('n', 'entry_type')->map(fn ($n) => (int) $n)->all();

        $vendorPending = DB::table('vendor_payouts')->whereIn('status', ['requested', 'approved'])
            ->selectRaw('COUNT(*)::int AS n, COALESCE(SUM(amount), 0)::bigint AS total')->first();
        $driverPending = DB::table('driver_payouts')->where('status', 'requested')
            ->selectRaw('COUNT(*)::int AS n, COALESCE(SUM(amount), 0)::bigint AS total')->first();

        return [
            'currency' => 'AFN',
            'period' => [
                'commission' => $flow('revenue:commission:%', 'revenue'),
                'stars_promotions' => $flow('expense:promotions:stars', 'expense'),
                'refunded_delivery_fees' => $flow('expense:refunded_delivery_fees', 'expense'),
                'entries' => $entries,
            ],
            'balances' => [
                'cash' => $balance('platform:cash', 'asset'),
                'cod_held_by_drivers' => $balance('driver:%:cod_held', 'asset'),
                'vendor_payable' => $balance('vendor:%:payable', 'liability'),
                'vendor_receivable' => $balance('vendor:%:receivable', 'asset'),
                'driver_payable' => $balance('driver:%:payable', 'liability'),
                'customer_refund_payable' => $balance('customer:%:refund_payable', 'liability'),
                'seller_commission_receivable' => $balance('customer:%:commission_receivable', 'asset'),
                'orders_in_progress' => $balance('platform:orders_in_progress', 'liability'),
            ],
            'pending' => [
                'vendor_payouts' => (int) $vendorPending->total, 'vendor_payouts_count' => (int) $vendorPending->n,
                'driver_payouts' => (int) $driverPending->total, 'driver_payouts_count' => (int) $driverPending->n,
                'open_reconciliations' => DB::table('financial_reconciliations')->where('status', 'open')->count(),
            ],
        ];
    }
}
