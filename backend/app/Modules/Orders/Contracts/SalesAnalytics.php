<?php

namespace App\Modules\Orders\Contracts;

use Carbon\CarbonImmutable;

/**
 * Sales figures for admin reports (ADMIN_DASHBOARD.md §3). Counts store orders (`vendor_orders`) placed in
 * [from, to), grouped by local calendar day in `timezone`. Amounts are integer minor units.
 *
 * Each figure set is: store_orders, orders, cancelled (cancelled or rejected store orders), goods (subtotal of the
 * store orders that are not cancelled or rejected), completed_goods (subtotal of completed ones), delivery_fees,
 * discounts (coupon and Stars discounts) — all ints.
 */
interface SalesAnalytics
{
    /**
     * @return array{
     *   currency:string,
     *   totals:array<string,int>,
     *   by_day:list<array<string,int|string>>,
     *   by_province:list<array<string,int|null>>,
     *   by_store:list<array<string,int>>,
     *   by_payment_method:list<array<string,int|string>>
     * } `by_day` has `date` (Y-m-d) for every day in the range; `by_province` has `province_id` (delivery
     *   address; null for pickup); `by_store` has `store_id`, the top `$topStores` by goods.
     */
    public function sales(CarbonImmutable $from, CarbonImmutable $to, string $timezone, int $topStores = 10): array;
}
