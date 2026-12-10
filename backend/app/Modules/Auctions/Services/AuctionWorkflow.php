<?php

namespace App\Modules\Auctions\Services;

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Models\SellerProfile;
use App\Modules\Finance\Contracts\SellerBalances;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Listing lifecycle (AUCTION_ENGINE.md §2): draft → pending_review → scheduled/live, or rejected;
 * cancellation only while there are no bids. Bids and closure live in BidPlacer / AuctionCloser.
 */
final class AuctionWorkflow
{
    public function __construct(private readonly SellerBalances $balances) {}

    public function activeSeller(int $userId): SellerProfile
    {
        $p = SellerProfile::query()->where('user_id', $userId)->first()
            ?? throw ProblemException::make(403, 'SELLER_PROFILE_REQUIRED');
        if (! $p->isActive()) {
            throw ProblemException::make(403, 'SELLER_SUSPENDED');
        }

        return $p;
    }

    /** @param array<string,mixed> $attributes validated, already mapped to columns */
    public function create(int $sellerId, array $attributes, ?string $ip): Auction
    {
        $this->activeSeller($sellerId);
        $cfg = config('tolbazar.auctions');

        return DB::transaction(function () use ($sellerId, $attributes, $ip, $cfg) {
            $a = new Auction;
            $a->forceFill($attributes + [
                'uuid' => (string) Str::uuid7(), 'number' => AuctionNumbers::next(), 'seller_id' => $sellerId, 'status' => 'draft',
                'snipe_window_seconds' => $cfg['snipe_window_seconds'], 'snipe_extension_seconds' => $cfg['snipe_extension_seconds'],
                'max_extensions' => $cfg['max_extensions'], 'created_ip' => $ip,
            ]);
            $a->original_ends_at = $a->ends_at;
            $a->save();
            Audit::record('auctions.created', $a, after: ['number' => $a->number]);

            return $a;
        });
    }

    /** @param array<string,mixed> $attributes */
    public function update(Auction $a, array $attributes): Auction
    {
        return DB::transaction(function () use ($a, $attributes) {
            $a = $this->lock($a->id, ['draft']);
            $a->forceFill($attributes);
            $a->original_ends_at = $a->ends_at;
            $a->save();

            return $a;
        });
    }

    public function submit(Auction $a): Auction
    {
        $seller = $this->activeSeller($a->seller_id);
        $max = (int) config('tolbazar.auctions.max_commission_owed');
        if (($owed = $this->balances->commissionOwed($a->seller_id)) > $max) {
            throw ProblemException::make(409, 'SELLER_COMMISSION_OWED', ['owed' => $owed]);
        }

        return DB::transaction(function () use ($a, $seller) {
            $a = $this->lock($a->id, ['draft']);
            if (! $a->images()->exists()) {
                throw ProblemException::make(422, 'AUCTION_IMAGE_REQUIRED');
            }
            $this->assertDuration($a->starts_at, $a->ends_at);
            $open = Auction::query()->where('seller_id', $a->seller_id)->whereIn('status', ['pending_review', 'scheduled', 'live'])->count();
            if ($open >= (int) config('tolbazar.auctions.max_live_per_seller')) {
                throw ProblemException::make(409, 'SELLER_AUCTION_LIMIT', ['limit' => (int) config('tolbazar.auctions.max_live_per_seller')]);
            }
            $a->forceFill(['status' => 'pending_review', 'submitted_at' => now()])->save();
            Audit::record('auctions.submitted', $a, before: ['status' => 'draft'], after: ['status' => 'pending_review', 'seller' => $seller->uuid]);

            return $a;
        });
    }

    /**
     * Approve: the auction starts at its planned time, or now if that has passed while in review,
     * keeping the planned duration.
     */
    public function approve(string $uuid, int $moderatorId): Auction
    {
        return DB::transaction(function () use ($uuid, $moderatorId) {
            $a = $this->lockByUuid($uuid, ['pending_review']);
            $now = CarbonImmutable::now();
            if ($a->starts_at <= $now) {
                $duration = $a->ends_at->getTimestamp() - $a->starts_at->getTimestamp();
                $a->starts_at = $now;
                $a->ends_at = $now->addSeconds($duration);
                $a->original_ends_at = $a->ends_at;
            }
            $status = $a->starts_at <= $now ? 'live' : 'scheduled';
            $a->forceFill(['status' => $status, 'moderated_by' => $moderatorId, 'moderated_at' => $now])->save();
            Audit::record('auctions.approved', $a, before: ['status' => 'pending_review'], after: ['status' => $status]);
            if ($status === 'live') {
                $this->published($a);
            }

            return $a;
        });
    }

    public function reject(string $uuid, int $moderatorId, string $reason): Auction
    {
        return DB::transaction(function () use ($uuid, $moderatorId, $reason) {
            $a = $this->lockByUuid($uuid, ['pending_review']);
            $a->forceFill(['status' => 'rejected', 'moderated_by' => $moderatorId, 'moderated_at' => now(), 'rejection_reason' => mb_substr($reason, 0, 500)])->save();
            Audit::record('auctions.rejected', $a, before: ['status' => 'pending_review'], after: ['status' => 'rejected', 'reason' => $reason]);

            return $a;
        });
    }

    /** By the seller (no reason needed) or a moderator. Never once there is a bid (also a CHECK). */
    public function cancel(Auction|string $auction, int $actorId, ?string $reason, bool $byModerator): Auction
    {
        return DB::transaction(function () use ($auction, $actorId, $reason, $byModerator) {
            $from = ['draft', 'pending_review', 'scheduled', 'live'];
            $a = is_string($auction) ? $this->lockByUuid($auction, $from) : $this->lock($auction->id, $from);
            if ($a->bid_count > 0) {
                throw ProblemException::make(409, 'AUCTION_HAS_BIDS');
            }
            $before = $a->status;
            $a->forceFill(['status' => 'cancelled', 'cancelled_by' => $actorId, 'cancel_reason' => $reason, 'closed_at' => now()])->save();
            Audit::record($byModerator ? 'auctions.cancelled_by_moderator' : 'auctions.cancelled', $a, before: ['status' => $before], after: ['status' => 'cancelled', 'reason' => $reason]);
            Outbox::record('auctions.cancelled', 'auction', $a->uuid, ['auction_uuid' => $a->uuid]);

            return $a;
        });
    }

    /** Scheduled auctions whose start time has come go live (scheduler, every minute). */
    public function startDue(): int
    {
        $n = 0;
        foreach (DB::table('auctions')->where('status', 'scheduled')->whereRaw('starts_at <= now()')->orderBy('id')->limit(500)->pluck('id') as $id) {
            DB::transaction(function () use ($id, &$n) {
                $a = Auction::query()->whereKey($id)->where('status', 'scheduled')->lockForUpdate()->first();
                if ($a !== null) {
                    $a->forceFill(['status' => 'live'])->save();
                    $this->published($a);
                    $n++;
                }
            });
        }

        return $n;
    }

    public function assertDuration(CarbonImmutable $starts, CarbonImmutable $ends): void
    {
        $cfg = config('tolbazar.auctions');
        $seconds = $ends->getTimestamp() - $starts->getTimestamp();
        if ($seconds < $cfg['min_duration_hours'] * 3600 || $seconds > $cfg['max_duration_days'] * 86400) {
            throw ProblemException::make(422, 'AUCTION_DURATION_INVALID', ['min_hours' => $cfg['min_duration_hours'], 'max_days' => $cfg['max_duration_days']]);
        }
    }

    private function published(Auction $a): void
    {
        Outbox::record('auctions.live', 'auction', $a->uuid, ['auction_uuid' => $a->uuid, 'ends_at' => $a->ends_at->toIso8601ZuluString()]);
    }

    private function lock(int $id, array $from): Auction
    {
        $a = Auction::query()->whereKey($id)->lockForUpdate()->firstOrFail();

        return $this->assertStatus($a, $from);
    }

    private function lockByUuid(string $uuid, array $from): Auction
    {
        $a = (Str::isUuid($uuid) ? Auction::query()->where('uuid', $uuid)->lockForUpdate()->first() : null)
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        return $this->assertStatus($a, $from);
    }

    private function assertStatus(Auction $a, array $from): Auction
    {
        if (! in_array($a->status, $from, true)) {
            throw ProblemException::make(409, 'AUCTION_STATUS_CONFLICT', ['status' => $a->status]);
        }

        return $a;
    }
}
