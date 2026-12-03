<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Shared\Outbox\Outbox;

/** Outbox events that keep search projections fresh. */
final class OfferEvents
{
    public static function changed(StoreProduct $offer): void
    {
        Outbox::record('inventory.offer_changed', 'store_product', $offer->uuid, [
            'offer_uuid' => $offer->uuid, 'offer_id' => $offer->id, 'business_id' => $offer->business_id,
            'store_id' => $offer->store_id, 'product_id' => $offer->product_id,
        ]);
    }

    public static function discountsChanged(int $businessId, string $discountUuid): void
    {
        Outbox::record('inventory.discounts_changed', 'discount', $discountUuid, ['business_id' => $businessId, 'discount_uuid' => $discountUuid]);
    }
}
