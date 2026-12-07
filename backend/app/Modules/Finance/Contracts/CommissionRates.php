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
}
