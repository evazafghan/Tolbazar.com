<?php

namespace App\Modules\Stars\Contracts;

/**
 * Stars coupons at checkout (STARS_ENGINE.md §5), for Orders. The discount is platform-funded
 * and never exceeds the goods total.
 */
interface StarCoupons
{
    /** What the coupon would take off a goods total now (read-only). */
    public function quote(int $userId, string $couponUuid, int $goodsTotal, string $currency): CouponQuote;

    /**
     * Marks the coupon used on an order, inside the caller's transaction (row lock), after the
     * same checks as quote(). Returns the quote; when it has an issue nothing was changed.
     */
    public function use(int $userId, string $couponUuid, int $goodsTotal, string $currency, string $orderUuid): CouponQuote;

    /** Gives the coupon used on this order back (every store order was cancelled). No-op if none. */
    public function release(string $orderUuid): void;
}
