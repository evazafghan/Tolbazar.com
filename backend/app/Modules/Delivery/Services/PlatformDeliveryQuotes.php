<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Geography\Contracts\DeliveryZones;
use App\Modules\Vendor\Contracts\FulfillmentOption as O;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;

/**
 * Decorates the Vendor module's fulfilment quotes with platform delivery (DELIVERY_ENGINE.md §1).
 * The store must allow it (Vendor reports NOT_OFFERED otherwise), the store and the drop-off must be
 * inside active delivery zones, and a fee rule must exist for the store's zone.
 */
final class PlatformDeliveryQuotes implements FulfillmentQuotes
{
    public function __construct(
        private readonly FulfillmentQuotes $inner,
        private readonly DeliveryZones $zones,
        private readonly FeeRules $rules,
    ) {}

    public function forStores(array $storeIds, ?float $lat, ?float $lng, array $subtotalByStore): array
    {
        $out = $this->inner->forStores($storeIds, $lat, $lng, $subtotalByStore);
        $dropZone = null;
        foreach ($out as $id => $store) {
            $current = $store->option(O::PLATFORM_DELIVERY);
            if ($current === null || $current->reason === 'NOT_OFFERED') {
                continue;
            }
            if ($lat === null || $lng === null) {
                $out[$id] = $store->withOption(new O(O::PLATFORM_DELIVERY, false, 'ADDRESS_REQUIRED'));

                continue;
            }
            $dropZone ??= $this->zones->zoneAt($lat, $lng) ?? false;
            $storeZone = $store->lat !== null && $store->lng !== null ? $this->zones->zoneAt($store->lat, $store->lng) : null;
            if ($dropZone === false || $storeZone === null) {
                $out[$id] = $store->withOption(new O(O::PLATFORM_DELIVERY, false, 'OUT_OF_AREA'));

                continue;
            }
            $meters = FeeRules::distanceM($store->lat, $store->lng, $lat, $lng);
            $fee = $this->rules->quote($storeZone->id, $meters);
            if ($fee === null) {
                $out[$id] = $store->withOption(new O(O::PLATFORM_DELIVERY, false, 'NOT_YET_AVAILABLE'));

                continue;
            }
            $travel = (int) ceil($meters / 1000 / max(1, (int) config('tolbazar.delivery.eta_speed_kmh')) * 60);
            $min = $store->prepTimeMinutes + $travel;
            $out[$id] = $store->withOption(new O(O::PLATFORM_DELIVERY, true, null, $fee->total, $fee->currency,
                $min, $min + (int) config('tolbazar.delivery.eta_spread_minutes'), round($meters / 1000, 1)));
        }

        return $out;
    }
}
