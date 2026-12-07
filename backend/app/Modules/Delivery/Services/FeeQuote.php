<?php

namespace App\Modules\Delivery\Services;

/** A platform delivery fee priced from one `delivery_fee_rules` row (all amounts in minor units). */
final readonly class FeeQuote
{
    public function __construct(
        public int $ruleId,
        public int $distanceM,
        public int $baseAmount,
        public int $distanceAmount,
        public int $surgeAmount,
        public int $total,
        public int $commissionBps,
        public string $currency,
    ) {}

    /** The platform's share of a fee (rounded down; the driver gets the rest). */
    public function commissionOf(int $fee): int
    {
        return intdiv($fee * $this->commissionBps, 10_000);
    }
}
