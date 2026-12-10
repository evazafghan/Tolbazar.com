<?php

namespace App\Modules\Stars\Services;

use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * The only writer of Stars (STARS_ENGINE.md §2). Every method must run inside a database
 * transaction and keeps the cached wallet equal to the append-only ledger:
 * credits are idempotent by key, debits consume lots oldest-expiry first.
 */
final class StarLedger
{
    public const CREDITS = ['earn', 'admin_award', 'promo_bonus'];

    /** Locks (creating if needed) the customer's wallet row. */
    public function lockWallet(int $userId): object
    {
        $this->inTransaction();
        DB::insert('INSERT INTO customer_star_wallets (user_id) VALUES (?) ON CONFLICT (user_id) DO NOTHING', [$userId]);

        return DB::table('customer_star_wallets')->where('user_id', $userId)->lockForUpdate()->first();
    }

    /**
     * Records a credit once per $key. Returns the transaction id, or null when the key was already
     * used (a duplicate event). Credits wait until $pendingDays have passed, and always wait while
     * the wallet is frozen (released by stars:release-pending once unfrozen).
     *
     * @param  array{rule_id?:?int,campaign_id?:?int,source_type?:?string,source_uuid?:?string,note?:?string,created_by?:?int}  $attrs
     */
    public function credit(int $userId, string $type, int $stars, string $key, int $pendingDays, ?int $lotExpiryDays, array $attrs = []): ?int
    {
        if (! in_array($type, self::CREDITS, true) || $stars <= 0) {
            throw new LogicException("not a credit: $type $stars");
        }
        $wallet = $this->lockWallet($userId);
        $pending = $pendingDays > 0 || $wallet->is_frozen;
        $row = DB::selectOne(
            'INSERT INTO star_transactions (uuid, user_id, type, stars, status, idempotency_key, rule_id, campaign_id, source_type,
                 source_uuid, note, available_at, lot_expiry_days, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, clock_timestamp() + make_interval(days => ?), ?, ?)
             ON CONFLICT (idempotency_key) DO NOTHING RETURNING id, available_at',
            [(string) Str::uuid7(), $userId, $type, $stars, $pending ? 'pending' : 'available', $key, $attrs['rule_id'] ?? null,
                $attrs['campaign_id'] ?? null, $attrs['source_type'] ?? null, $attrs['source_uuid'] ?? null, $attrs['note'] ?? null,
                $pendingDays, $lotExpiryDays, $attrs['created_by'] ?? null],
        );
        if ($row === null) {
            return null;
        }
        DB::table('customer_star_wallets')->where('user_id', $userId)->update([
            $pending ? 'pending' : 'available' => DB::raw(($pending ? 'pending' : 'available')." + $stars"),
            'total_earned' => DB::raw("total_earned + $stars"),
            'updated_at' => now(),
        ]);
        if (! $pending) {
            $this->openLot($row->id, $userId, $stars, $lotExpiryDays);
        }

        return (int) $row->id;
    }

    /**
     * Records a debit, consuming lots FIFO by expiry. The wallet must be locked by the caller
     * (lockWallet) so the balance cannot change in between. Refuses when not enough is available.
     *
     * @param  ?int  $onlyLot  consume this lot only (expiry)
     */
    public function debit(int $userId, string $type, int $stars, string $key, array $attrs = [], ?int $onlyLot = null): int
    {
        if (in_array($type, self::CREDITS, true) || $stars <= 0) {
            throw new LogicException("not a debit: $type $stars");
        }
        $this->inTransaction();
        $wallet = DB::table('customer_star_wallets')->where('user_id', $userId)->first();
        if ($wallet === null || $wallet->available < $stars) {
            throw ProblemException::make(409, 'STARS_INSUFFICIENT', ['available' => (int) ($wallet->available ?? 0), 'needed' => $stars]);
        }
        $txId = (int) DB::table('star_transactions')->insertGetId([
            'uuid' => (string) Str::uuid7(), 'user_id' => $userId, 'type' => $type, 'stars' => -$stars, 'status' => 'available',
            'idempotency_key' => $key, 'rule_id' => $attrs['rule_id'] ?? null, 'source_type' => $attrs['source_type'] ?? null,
            'source_uuid' => $attrs['source_uuid'] ?? null, 'note' => $attrs['note'] ?? null, 'created_by' => $attrs['created_by'] ?? null,
            'created_at' => DB::raw('clock_timestamp()'),
        ]);
        $left = $stars;
        $lots = DB::table('star_lots')->where('user_id', $userId)->where('remaining', '>', 0)
            ->when($onlyLot, fn ($q) => $q->where('id', $onlyLot))
            ->orderByRaw('expires_at ASC NULLS LAST, id ASC')->lockForUpdate()->get();
        foreach ($lots as $lot) {
            $take = min($left, (int) $lot->remaining);
            DB::table('star_lots')->where('id', $lot->id)->update(['remaining' => $lot->remaining - $take]);
            DB::table('star_lot_consumptions')->insert(['lot_id' => $lot->id, 'transaction_id' => $txId, 'stars' => $take]);
            $left -= $take;
            if ($left === 0) {
                break;
            }
        }
        if ($left !== 0) {
            // The cached balance said yes but the lots disagree: never write a partial debit.
            throw new LogicException("star lots of user $userId short by $left");
        }
        $total = match ($type) {
            'redeem' => 'total_redeemed',
            'expire' => 'total_expired',
            default => null,
        };
        DB::table('customer_star_wallets')->where('user_id', $userId)->update(array_filter([
            'available' => DB::raw("available - $stars"),
            $total => $total ? DB::raw("$total + $stars") : null,
            'updated_at' => now(),
        ]));

        return $txId;
    }

    /** Makes a pending credit available and opens its lot. False if it was no longer pending or the wallet is frozen. */
    public function release(int $transactionId): bool
    {
        $this->inTransaction();
        $tx = DB::table('star_transactions')->where('id', $transactionId)->first();
        if ($tx === null || $tx->status !== 'pending') {
            return false;
        }
        $wallet = $this->lockWallet((int) $tx->user_id);
        $tx = DB::table('star_transactions')->where('id', $transactionId)->lockForUpdate()->first();
        if ($tx->status !== 'pending' || $wallet->is_frozen) {
            return false;
        }
        DB::table('star_transactions')->where('id', $tx->id)->update(['status' => 'available']);
        DB::table('customer_star_wallets')->where('user_id', $tx->user_id)->update([
            'pending' => DB::raw("pending - {$tx->stars}"), 'available' => DB::raw("available + {$tx->stars}"), 'updated_at' => now(),
        ]);
        $this->openLot((int) $tx->id, (int) $tx->user_id, (int) $tx->stars, $tx->lot_expiry_days !== null ? (int) $tx->lot_expiry_days : null);

        return true;
    }

    private function openLot(int $txId, int $userId, int $stars, ?int $expiryDays): void
    {
        DB::insert(
            'INSERT INTO star_lots (earn_transaction_id, user_id, original, remaining, expires_at)
             VALUES (?, ?, ?, ?, CASE WHEN ?::int IS NULL THEN NULL ELSE clock_timestamp() + make_interval(days => ?::int) END)',
            [$txId, $userId, $stars, $stars, $expiryDays, $expiryDays],
        );
    }

    private function inTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('StarLedger must be used inside a database transaction.');
        }
    }
}
