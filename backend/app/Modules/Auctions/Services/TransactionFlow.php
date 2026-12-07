<?php

namespace App\Modules\Auctions\Services;

use App\Modules\Auctions\Models\AuctionDispute;
use App\Modules\Auctions\Models\AuctionTransaction;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * After a won auction: cash at handover (AUCTION_ENGINE.md §4). The buyer confirms receipt (or the
 * transaction completes some days after the seller marked it handed over), the seller may report a
 * no-show after the payment due date, and the buyer may open one dispute that a moderator decides.
 * Completion is the only event that charges commission (Finance consumes it).
 */
final class TransactionFlow
{
    public function handedOver(AuctionTransaction $tx, int $sellerId, string $method): AuctionTransaction
    {
        return $this->change($tx, function (AuctionTransaction $t) use ($sellerId, $method) {
            $this->party($t, $sellerId, 'seller');
            $this->status($t, ['awaiting_fulfillment']);
            if ($t->handed_over_at !== null) {
                throw ProblemException::make(409, 'ALREADY_HANDED_OVER');
            }
            $a = $t->auction;
            if (($method === 'pickup' && ! $a->allows_pickup) || ($method === 'seller_delivery' && ! $a->allows_seller_delivery)) {
                throw ProblemException::make(422, 'FULFILLMENT_NOT_OFFERED');
            }
            $t->forceFill(['fulfillment_method' => $method, 'handed_over_at' => now()])->save();
            Audit::record('auctions.handed_over', $t, after: ['method' => $method]);
        });
    }

    public function confirmReceived(AuctionTransaction $tx, int $buyerId): AuctionTransaction
    {
        return $this->change($tx, function (AuctionTransaction $t) use ($buyerId) {
            $this->party($t, $buyerId, 'buyer');
            $this->status($t, ['awaiting_fulfillment']);
            if ($t->handed_over_at === null) {
                // The buyer has the item: the seller simply did not mark it; record it as a pickup.
                $t->forceFill(['fulfillment_method' => $t->auction->allows_pickup ? 'pickup' : 'seller_delivery', 'handed_over_at' => now()]);
            }
            $this->complete($t, 'buyer_confirmed');
        });
    }

    public function reportNoShow(AuctionTransaction $tx, int $sellerId): AuctionTransaction
    {
        return $this->change($tx, function (AuctionTransaction $t) use ($sellerId) {
            $this->party($t, $sellerId, 'seller');
            $this->status($t, ['awaiting_fulfillment']);
            if ($t->handed_over_at !== null) {
                throw ProblemException::make(409, 'ALREADY_HANDED_OVER');
            }
            if ($t->payment_due_at->isFuture()) {
                throw ProblemException::make(409, 'PAYMENT_NOT_YET_DUE', ['payment_due_at' => $t->payment_due_at->toIso8601ZuluString()]);
            }
            $t->forceFill(['status' => 'payment_failed'])->save();
            Audit::record('auctions.buyer_no_show', $t, before: ['status' => 'awaiting_fulfillment'], after: ['status' => 'payment_failed']);
            Outbox::record('auctions.transaction_failed', 'auction_transaction', $t->uuid, ['transaction_uuid' => $t->uuid, 'buyer_id' => $t->buyer_id]);
        });
    }

    public function openDispute(AuctionTransaction $tx, int $buyerId, string $reason, string $description): AuctionTransaction
    {
        return $this->change($tx, function (AuctionTransaction $t) use ($buyerId, $reason, $description) {
            $this->party($t, $buyerId, 'buyer');
            $this->status($t, ['awaiting_fulfillment']);
            AuctionDispute::query()->forceCreate([
                'uuid' => (string) Str::uuid7(), 'auction_transaction_id' => $t->id, 'opened_by' => $buyerId,
                'reason_code' => $reason, 'description' => $description,
            ]);
            $t->forceFill(['status' => 'disputed'])->save();
            Audit::record('auctions.dispute_opened', $t, before: ['status' => 'awaiting_fulfillment'], after: ['status' => 'disputed', 'reason' => $reason]);
        });
    }

    /** A moderator decides: for the seller → completed (commission charged); for the buyer → refunded. */
    public function resolveDispute(AuctionTransaction $tx, int $moderatorId, string $outcome, string $resolution): AuctionTransaction
    {
        return $this->change($tx, function (AuctionTransaction $t) use ($moderatorId, $outcome, $resolution) {
            $this->status($t, ['disputed']);
            $d = AuctionDispute::query()->where('auction_transaction_id', $t->id)->lockForUpdate()->firstOrFail();
            $d->forceFill(['status' => $outcome === 'seller' ? 'resolved_seller' : 'resolved_buyer', 'resolution' => $resolution,
                'resolved_by' => $moderatorId, 'resolved_at' => now()])->save();
            if ($outcome === 'seller') {
                if ($t->handed_over_at === null) {
                    $t->forceFill(['fulfillment_method' => $t->auction->allows_pickup ? 'pickup' : 'seller_delivery', 'handed_over_at' => now()]);
                }
                $this->complete($t, 'dispute_resolved_seller');
            } else {
                $t->forceFill(['status' => 'refunded'])->save();
                Outbox::record('auctions.transaction_refunded', 'auction_transaction', $t->uuid, ['transaction_uuid' => $t->uuid]);
            }
            Audit::record('auctions.dispute_resolved', $t, before: ['status' => 'disputed'], after: ['outcome' => $outcome, 'resolution' => $resolution]);
        });
    }

    /** Handed over long enough ago without a dispute → completed (scheduler). */
    public function autoCompleteDue(): int
    {
        $n = 0;
        $ids = DB::table('auction_transactions')->where('status', 'awaiting_fulfillment')->whereNotNull('handed_over_at')
            ->where('handed_over_at', '<=', now()->subDays((int) config('tolbazar.auctions.auto_complete_days')))->orderBy('id')->limit(500)->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$n) {
                $t = AuctionTransaction::query()->whereKey($id)->where('status', 'awaiting_fulfillment')->lockForUpdate()->first();
                if ($t !== null) {
                    $this->complete($t, 'auto_completed');
                    $n++;
                }
            });
        }

        return $n;
    }

    private function complete(AuctionTransaction $t, string $how): void
    {
        $t->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
        Audit::record('auctions.transaction_completed', $t, after: ['how' => $how]);
        Outbox::record('auctions.transaction_completed', 'auction_transaction', $t->uuid, [
            'transaction_uuid' => $t->uuid, 'seller_id' => $t->seller_id, 'buyer_id' => $t->buyer_id, 'hammer' => $t->hammer_amount,
            'commission' => $t->commission_amount, 'commission_rule_id' => $t->commission_rule_id, 'currency' => $t->currency, 'how' => $how,
        ]);
    }

    private function change(AuctionTransaction $tx, callable $fn): AuctionTransaction
    {
        return DB::transaction(function () use ($tx, $fn) {
            $t = AuctionTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
            $fn($t);

            return $t->refresh();
        });
    }

    private function party(AuctionTransaction $t, int $userId, string $role): void
    {
        if ((int) ($role === 'buyer' ? $t->buyer_id : $t->seller_id) !== $userId) {
            throw ProblemException::make(403, 'AUCTION_PARTY_ONLY', ['required' => $role]);
        }
    }

    private function status(AuctionTransaction $t, array $from): void
    {
        if (! in_array($t->status, $from, true)) {
            throw ProblemException::make(409, 'TRANSACTION_STATUS_CONFLICT', ['status' => $t->status]);
        }
    }
}
