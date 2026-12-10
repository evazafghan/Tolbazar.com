<?php

namespace App\Modules\Stars\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Scheduled Stars work: release pending credits, expire lots and coupons, reconcile wallets. */
final class Maintenance
{
    public function __construct(private readonly StarLedger $ledger) {}

    /** Pending credits whose time has come (frozen wallets wait). One transaction each. */
    public function releaseDue(int $limit = 500): int
    {
        $ids = DB::table('star_transactions as t')->join('customer_star_wallets as w', 'w.user_id', '=', 't.user_id')
            ->where('t.status', 'pending')->whereRaw('t.available_at <= clock_timestamp()')->where('w.is_frozen', false)
            ->orderBy('t.id')->limit($limit)->pluck('t.id');
        $n = 0;
        foreach ($ids as $id) {
            $n += DB::transaction(fn () => $this->ledger->release((int) $id)) ? 1 : 0;
        }

        return $n;
    }

    /** Lots past their expiry lose what is left (one expire row per lot); issued coupons past expiry become expired. */
    public function expireDue(int $limit = 1000): array
    {
        $lots = DB::table('star_lots')->where('remaining', '>', 0)->whereNotNull('expires_at')
            ->whereRaw('expires_at <= clock_timestamp()')->orderBy('expires_at')->limit($limit)->get(['id', 'user_id']);
        $expired = 0;
        foreach ($lots as $lot) {
            $expired += DB::transaction(function () use ($lot) {
                $this->ledger->lockWallet((int) $lot->user_id);
                $remaining = (int) DB::table('star_lots')->where('id', $lot->id)->lockForUpdate()->value('remaining');
                if ($remaining === 0) {
                    return 0;
                }
                $this->ledger->debit((int) $lot->user_id, 'expire', $remaining, "expire:lot:{$lot->id}", ['source_type' => 'star_lot'], onlyLot: (int) $lot->id);

                return $remaining;
            });
        }
        $coupons = DB::table('coupons')->where('status', 'issued')->whereRaw('expires_at <= clock_timestamp()')
            ->update(['status' => 'expired', 'updated_at' => now()]);

        return ['lots' => $lots->count(), 'stars' => $expired, 'coupons' => $coupons];
    }

    /** Wallet = ledger = lots, per customer. Differences are stored for staff, never auto-corrected. */
    public function reconcile(): int
    {
        $rows = DB::select(<<<'SQL'
            SELECT w.user_id, w.available, w.pending,
                   COALESCE(t.available, 0) AS ledger_available, COALESCE(t.pending, 0) AS ledger_pending,
                   COALESCE(l.remaining, 0) AS lots
            FROM customer_star_wallets w
            LEFT JOIN (SELECT user_id, SUM(stars) FILTER (WHERE status = 'available') AS available,
                              SUM(stars) FILTER (WHERE status = 'pending') AS pending
                       FROM star_transactions GROUP BY user_id) t ON t.user_id = w.user_id
            LEFT JOIN (SELECT user_id, SUM(remaining) AS remaining FROM star_lots GROUP BY user_id) l ON l.user_id = w.user_id
            WHERE w.available <> COALESCE(t.available, 0) OR w.pending <> COALESCE(t.pending, 0) OR w.available <> COALESCE(l.remaining, 0)
            SQL);
        $now = now();
        foreach ($rows as $r) {
            foreach ([['available', $r->ledger_available, $r->available], ['pending', $r->ledger_pending, $r->pending], ['lots', $r->available, $r->lots]] as [$kind, $expected, $actual]) {
                if ((int) $expected !== (int) $actual) {
                    DB::table('star_reconciliation_issues')->insert(['run_at' => $now, 'user_id' => $r->user_id, 'kind' => $kind, 'expected' => $expected, 'actual' => $actual]);
                    Log::error('stars reconciliation mismatch', ['user_id' => $r->user_id, 'kind' => $kind, 'expected' => $expected, 'actual' => $actual]);
                }
            }
        }

        return count($rows);
    }
}
