<?php

namespace App\Modules\Auctions\Services;

use App\Modules\Identity\Contracts\AccountSignals;
use App\Modules\Identity\Contracts\UserSummary;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bid placement (AUCTION_ENGINE.md §3, SYSTEM_ARCHITECTURE.md §9.3, ADR-08). One transaction with
 * the auction row locked, so concurrent bids are serialised and exactly one wins each price step.
 * Times come from the database clock. The bid row is append-only; a seller bidding on their own
 * auction or a bid on an auction that is not live is also refused by a trigger.
 */
final class BidPlacer
{
    public function __construct(private readonly AccountSignals $signals) {}

    /**
     * @param  array{id:int,ip:?string}|null  $session
     * @return array{bid: object, auction: object, replayed: bool}
     */
    public function place(string $auctionUuid, UserSummary $bidder, int $amount, string $key, ?array $session): array
    {
        if (! $bidder->isActive) {
            throw ProblemException::make(403, 'ACCOUNT_NOT_ACTIVE');
        }
        if (! $bidder->phoneVerified) {
            throw ProblemException::make(403, 'PHONE_NOT_VERIFIED');
        }

        return DB::transaction(function () use ($auctionUuid, $bidder, $amount, $key, $session) {
            $a = DB::selectOne('SELECT a.*, clock_timestamp() AS db_now FROM auctions a WHERE a.uuid = ? FOR UPDATE',
                [Str::isUuid($auctionUuid) ? $auctionUuid : null]) ?? throw ProblemException::make(404, 'NOT_FOUND');
            if (in_array($a->status, ['draft', 'pending_review', 'rejected'], true)) {
                throw ProblemException::make(404, 'NOT_FOUND'); // not public
            }

            // A replay of a bid this bidder already placed with this key returns that bid.
            $existing = DB::table('auction_bids')->where('bidder_id', $bidder->id)->where('idempotency_key', $key)->first();
            if ($existing !== null) {
                if ((int) $existing->auction_id !== (int) $a->id || (int) $existing->amount !== $amount) {
                    throw ProblemException::make(422, 'IDEMPOTENCY_KEY_REUSED');
                }

                return ['bid' => $existing, 'auction' => $a, 'replayed' => true];
            }

            $now = CarbonImmutable::parse($a->db_now);
            if ($a->status !== 'live' || $now->lt(CarbonImmutable::parse($a->starts_at)) || $now->gte(CarbonImmutable::parse($a->ends_at))) {
                throw ProblemException::make(409, 'AUCTION_CLOSED', ['status' => $a->status]);
            }
            if ((int) $a->seller_id === $bidder->id) {
                throw ProblemException::make(403, 'SELF_BID');
            }
            $minimum = $a->current_price_amount === null ? (int) $a->starting_price_amount : (int) $a->current_price_amount + (int) $a->min_increment_amount;
            if ($amount < $minimum) {
                throw ProblemException::make(422, 'BID_BELOW_MINIMUM', ['minimum' => $minimum]);
            }
            $ceiling = max($minimum, (int) ($a->current_price_amount ?? $a->starting_price_amount) * (int) config('tolbazar.auctions.max_bid_multiple'));
            if ($amount > $ceiling) {
                throw ProblemException::make(422, 'BID_TOO_HIGH', ['maximum' => $ceiling]);
            }
            $leader = $a->current_winner_bid_id ? DB::table('auction_bids')->where('id', $a->current_winner_bid_id)->first() : null;
            if ($leader !== null && (int) $leader->bidder_id === $bidder->id) {
                throw ProblemException::make(409, 'ALREADY_HIGHEST_BIDDER');
            }

            $flags = $this->flags($bidder->id, (int) $a->seller_id, $session['ip'] ?? null);
            $uuid = (string) Str::uuid7();
            $bidId = DB::selectOne('INSERT INTO auction_bids (uuid, auction_id, bidder_id, amount, idempotency_key, ip, device_session_id, flags)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?::text[]) RETURNING id',
                [$uuid, $a->id, $bidder->id, $amount, $key, $session['ip'] ?? null, $session['id'] ?? null, '{'.implode(',', $flags).'}'])->id;

            // Anti-sniping: a bid inside the window extends the end, up to max_extensions times.
            $extend = CarbonImmutable::parse($a->ends_at)->getTimestamp() - $now->getTimestamp() < (int) $a->snipe_window_seconds
                && (int) $a->extensions_used < (int) $a->max_extensions;
            DB::update('UPDATE auctions SET current_price_amount = ?, current_winner_bid_id = ?, bid_count = bid_count + 1,
                          ends_at = CASE WHEN ? THEN ends_at + make_interval(secs => snipe_extension_seconds) ELSE ends_at END,
                          extensions_used = extensions_used + CASE WHEN ? THEN 1 ELSE 0 END, updated_at = now()
                        WHERE id = ?', [$amount, $bidId, $extend, $extend, $a->id]);

            $after = DB::selectOne('SELECT * FROM auctions WHERE id = ?', [$a->id]);
            $bid = DB::table('auction_bids')->where('id', $bidId)->first();
            Outbox::record('auctions.bid_placed', 'auction', $a->uuid, [
                'auction_uuid' => $a->uuid, 'bid_uuid' => $uuid, 'amount' => $amount, 'bid_count' => (int) $after->bid_count,
                'ends_at' => CarbonImmutable::parse($after->ends_at)->utc()->toIso8601ZuluString(), 'extended' => $extend, 'flags' => $flags,
            ]);
            if ($leader !== null) {
                Outbox::record('auctions.outbid', 'auction', $a->uuid, ['auction_uuid' => $a->uuid, 'user_id' => (int) $leader->bidder_id, 'amount' => $amount]);
            }

            return ['bid' => $bid, 'auction' => $after, 'replayed' => false];
        });
    }

    /** Shill-bidding signals (AUCTION_ENGINE.md §3): flagged for moderators, never refused. @return list<string> */
    private function flags(int $bidderId, int $sellerId, ?string $ip): array
    {
        $cfg = config('tolbazar.auctions');
        $flags = $this->signals->linkReasons($bidderId, $sellerId, $ip, (int) $cfg['shared_ip_lookback_days']);
        $created = $this->signals->accountCreatedAt($bidderId);
        if ($created !== null && CarbonImmutable::instance($created)->gt(now()->subHours((int) $cfg['new_account_flag_hours']))) {
            $flags[] = 'new_account';
        }

        return $flags;
    }
}
