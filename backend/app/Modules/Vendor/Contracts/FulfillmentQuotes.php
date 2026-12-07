<?php

namespace App\Modules\Vendor\Contracts;

/**
 * Delivery and pickup options per store. Vendor delivery fees come from the store's
 * `vendor_delivery_settings` (never hardcoded). Platform delivery is reported as
 * NOT_YET_AVAILABLE until the delivery engine (Phase 8) and its fee rules exist.
 */
interface FulfillmentQuotes
{
    /**
     * @param  list<int>  $storeIds
     * @param  array<int,int>  $subtotalByStore  goods subtotal per store (for "free over" rules)
     * @return array<int,StoreFulfillment> keyed by store id; unknown stores are absent
     */
    public function forStores(array $storeIds, ?float $lat, ?float $lng, array $subtotalByStore): array;
}
