<?php

namespace App\Modules\Stars\Contracts;

/** A coupon applied to a checkout: the discount it gives, or why it cannot be used. */
final readonly class CouponQuote
{
    public function __construct(
        public string $couponUuid,
        public string $code,
        /** Discount in minor units (0 when $issue is set). */
        public int $amount,
        /** Stars the customer spent on this coupon. */
        public int $starsCost,
        /** COUPON_NOT_FOUND, COUPON_EXPIRED, COUPON_USED, COUPON_MIN_ORDER, COUPON_CURRENCY, or null. */
        public ?string $issue,
        /** @var array<string,string>|null name per locale */
        public ?array $name = null,
    ) {}
}
