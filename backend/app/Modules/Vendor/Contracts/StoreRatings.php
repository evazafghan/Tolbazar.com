<?php

namespace App\Modules\Vendor\Contracts;

/** What the Ratings module needs from Vendor (RATING_SYSTEM.md §A3, §A4). */
interface StoreRatings
{
    /**
     * Users who are (or were invited as) members of the business: they may not rate its stores.
     *
     * @return list<int>
     */
    public function memberUserIds(int $businessId): array;

    public function recordAggregate(int $storeId, ?float $average, int $count, ?float $score): void;
}
