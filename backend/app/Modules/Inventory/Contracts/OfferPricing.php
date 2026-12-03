<?php

namespace App\Modules\Inventory\Contracts;

use DateTimeInterface;

/** Current customer price of offers (base price minus the best active vendor discount). */
interface OfferPricing
{
    /** @param list<int> $offerIds @return array<int,PriceQuote> keyed by offer id */
    public function quote(array $offerIds, ?DateTimeInterface $at = null): array;

    /** Businesses whose discounts started or ended in [$from, $to). @return list<int> */
    public function businessesWithDiscountBoundaries(DateTimeInterface $from, DateTimeInterface $to): array;
}
