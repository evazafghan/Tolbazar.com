<?php

namespace App\Modules\Finance\Contracts;

/** Sales commission from `commission_rules` (FINANCE_ENGINE.md §4). Never hardcoded. */
interface CommissionRates
{
    /**
     * The rate for each product of a business, now: the business rule, else the rule of the
     * product's category or nearest ancestor, else the global rule (higher priority, then newer).
     * No rule → 0 bps and a null rule id.
     *
     * @param  list<string>  $productUuids
     * @return array<string, CommissionRate> by product UUID
     */
    public function forProducts(int $businessId, array $productUuids): array;

    /**
     * The auction commission for an item in $categoryId, now (AUCTION_ENGINE.md §5): the rule of the
     * category or its nearest ancestor, else the global auction rule. No rule → 0 bps, null rule id.
     */
    public function forAuction(int $categoryId): CommissionRate;
}
