<?php

namespace App\Modules\Stars\Services;

use App\Modules\Stars\Contracts\CouponQuote;
use App\Modules\Stars\Contracts\StarCoupons;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Personal, single-use, platform-funded coupons issued by rewards (STARS_ENGINE.md §4–5). */
final class Coupons implements StarCoupons
{
    /** No 0/O, 1/I/L: codes are read aloud and typed on phones. */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function quote(int $userId, string $couponUuid, int $goodsTotal, string $currency): CouponQuote
    {
        return $this->check($this->find($userId, $couponUuid, false), $couponUuid, $goodsTotal, $currency);
    }

    public function use(int $userId, string $couponUuid, int $goodsTotal, string $currency, string $orderUuid): CouponQuote
    {
        $c = $this->find($userId, $couponUuid, true);
        $q = $this->check($c, $couponUuid, $goodsTotal, $currency);
        if ($q->issue === null) {
            DB::table('coupons')->where('id', $c->id)->update([
                'status' => 'used', 'used_at' => DB::raw('clock_timestamp()'), 'used_on_order' => $orderUuid, 'updated_at' => now(),
            ]);
        }

        return $q;
    }

    public function release(string $orderUuid): void
    {
        $c = DB::table('coupons')->where('used_on_order', $orderUuid)->where('status', 'used')->lockForUpdate()->first();
        if ($c === null) {
            return;
        }
        $expired = DB::selectOne('SELECT ?::timestamptz <= clock_timestamp() AS e', [$c->expires_at])->e;
        DB::table('coupons')->where('id', $c->id)->update([
            'status' => $expired ? 'expired' : 'issued', 'used_at' => null, 'used_on_order' => null, 'updated_at' => now(),
        ]);
    }

    /** Creates a coupon for a reward (inside the redemption transaction). */
    public function issue(int $userId, object $reward): object
    {
        $id = DB::table('coupons')->insertGetId([
            'uuid' => (string) Str::uuid7(), 'code' => $this->code(), 'user_id' => $userId,
            'value_amount' => $reward->value_amount, 'currency' => $reward->currency, 'min_order_amount' => $reward->min_order_amount,
            'stars_cost' => $reward->cost_stars, 'name' => $reward->name,
            'expires_at' => DB::raw("clock_timestamp() + make_interval(days => {$reward->valid_days})"),
        ]);

        return DB::table('coupons')->where('id', $id)->first();
    }

    private function find(int $userId, string $uuid, bool $lock): ?object
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }

        return DB::table('coupons')->where('uuid', $uuid)->where('user_id', $userId)
            ->selectRaw('coupons.*, expires_at <= clock_timestamp() AS is_expired')
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }

    private function check(?object $c, string $uuid, int $goodsTotal, string $currency): CouponQuote
    {
        if ($c === null) {
            return new CouponQuote($uuid, '', 0, 0, 'COUPON_NOT_FOUND');
        }
        $issue = match (true) {
            $c->status === 'used' => 'COUPON_USED',
            $c->status === 'expired' || $c->is_expired => 'COUPON_EXPIRED',
            $c->currency !== $currency => 'COUPON_CURRENCY',
            $goodsTotal < (int) $c->min_order_amount => 'COUPON_MIN_ORDER',
            default => null,
        };

        return new CouponQuote($c->uuid, $c->code, $issue ? 0 : min((int) $c->value_amount, $goodsTotal), (int) $c->stars_cost, $issue,
            json_decode($c->name, true));
    }

    private function code(): string
    {
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = 'TB-'.substr($s, 0, 4).'-'.substr($s, 4);
        } while (DB::table('coupons')->where('code', $code)->exists());

        return $code;
    }
}
