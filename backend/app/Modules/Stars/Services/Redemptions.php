<?php

namespace App\Modules\Stars\Services;

use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Exchanging Stars for a reward that issues a coupon (STARS_ENGINE.md §4, scenario 17). */
final class Redemptions
{
    public function __construct(private readonly StarLedger $ledger, private readonly Coupons $coupons) {}

    /** @return object the star_redemptions row (replays of the same key return the first one) */
    public function redeem(int $userId, string $rewardUuid, string $idempotencyKey): object
    {
        $key = "redeem:$userId:$idempotencyKey";

        return DB::transaction(function () use ($userId, $rewardUuid, $key) {
            $wallet = $this->ledger->lockWallet($userId);
            $done = DB::table('star_transactions')->where('idempotency_key', $key)->value('id');
            if ($done !== null) {
                return DB::table('star_redemptions')->where('transaction_id', $done)->first();
            }
            if ($wallet->is_frozen) {
                throw ProblemException::make(409, 'STARS_WALLET_FROZEN');
            }
            $reward = Str::isUuid($rewardUuid)
                ? DB::table('star_reward_items')->where('uuid', $rewardUuid)->where('status', 'active')->lockForUpdate()->first()
                : null;
            if ($reward === null) {
                throw ProblemException::make(404, 'REWARD_NOT_FOUND');
            }
            if ($reward->stock !== null && (int) $reward->stock < 1) {
                throw ProblemException::make(409, 'REWARD_OUT_OF_STOCK');
            }
            $coupon = $this->coupons->issue($userId, $reward);
            $txId = $this->ledger->debit($userId, 'redeem', (int) $reward->cost_stars, $key, [
                'source_type' => 'coupon', 'source_uuid' => $coupon->uuid,
            ]);
            if ($reward->stock !== null) {
                DB::table('star_reward_items')->where('id', $reward->id)->update(['stock' => DB::raw('stock - 1'), 'updated_at' => now()]);
            }
            $id = DB::table('star_redemptions')->insertGetId([
                'uuid' => (string) Str::uuid7(), 'user_id' => $userId, 'reward_item_id' => $reward->id,
                'stars' => $reward->cost_stars, 'transaction_id' => $txId, 'coupon_id' => $coupon->id,
            ]);
            Audit::record('stars.redeemed', after: ['reward' => $reward->uuid, 'coupon' => $coupon->uuid, 'stars' => (int) $reward->cost_stars]);

            return DB::table('star_redemptions')->where('id', $id)->first();
        });
    }
}
