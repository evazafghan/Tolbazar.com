<?php

namespace App\Modules\Auctions\Services;

use App\Modules\Finance\Contracts\CommissionRates;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Outbox\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Closure (AUCTION_ENGINE.md §2, SYSTEM_ARCHITECTURE.md §9.3): live auctions whose end time has
 * passed by the database clock. Each auction closes in its own transaction with its row locked
 * (SKIP LOCKED, so concurrent runs never block or double-close); the status guard makes a repeat
 * a no-op. Highest bid ≥ reserve (or starting price) → won + one auction transaction; else unsold.
 */
final class AuctionCloser
{
    public function __construct(private readonly CommissionRates $commission) {}

    /** @return array{won: int, unsold: int} */
    public function closeDue(int $limit = 500): array
    {
        $out = ['won' => 0, 'unsold' => 0];
        for ($i = 0; $i < $limit; $i++) {
            $result = DB::transaction(function () {
                $a = DB::selectOne("SELECT * FROM auctions WHERE status = 'live' AND ends_at <= clock_timestamp()
                                    ORDER BY ends_at, id LIMIT 1 FOR UPDATE SKIP LOCKED");

                return $a === null ? null : $this->close($a);
            });
            if ($result === null) {
                break;
            }
            $out[$result]++;
        }

        return $out;
    }

    private function close(object $a): string
    {
        $bid = $a->current_winner_bid_id ? DB::table('auction_bids')->where('id', $a->current_winner_bid_id)->first() : null;
        $won = $bid !== null && (int) $bid->amount >= (int) ($a->reserve_price_amount ?? $a->starting_price_amount);
        DB::update('UPDATE auctions SET status = ?, closed_at = clock_timestamp(), updated_at = now() WHERE id = ?', [$won ? 'won' : 'unsold', $a->id]);
        $payload = ['auction_uuid' => $a->uuid, 'outcome' => $won ? 'won' : 'unsold', 'bid_count' => (int) $a->bid_count,
            'reserve_met' => $won, 'seller_id' => (int) $a->seller_id];

        if ($won) {
            $rate = $this->commission->forAuction((int) $a->category_id);
            $txUuid = (string) Str::uuid7();
            DB::table('auction_transactions')->insert([
                'uuid' => $txUuid, 'auction_id' => $a->id, 'buyer_id' => $bid->bidder_id, 'seller_id' => $a->seller_id,
                'winning_bid_id' => $bid->id, 'hammer_amount' => $bid->amount, 'currency' => $a->currency,
                'commission_bps_snapshot' => $rate->bps, 'commission_rule_id' => $rate->ruleId, 'commission_amount' => $rate->of((int) $bid->amount),
                'status' => 'awaiting_fulfillment', 'payment_due_at' => now()->addDays((int) config('tolbazar.auctions.payment_due_days')),
            ]);
            $payload += ['transaction_uuid' => $txUuid, 'buyer_id' => (int) $bid->bidder_id, 'hammer' => (int) $bid->amount, 'currency' => $a->currency];
        }
        Audit::record('auctions.closed', after: $payload);
        Outbox::record('auctions.closed', 'auction', $a->uuid, $payload);

        return $won ? 'won' : 'unsold';
    }
}
