<?php

namespace App\Modules\Vendor\Services;

use App\Modules\Vendor\Contracts\FulfillmentOption as O;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use App\Modules\Vendor\Contracts\StoreFulfillment;
use Illuminate\Support\Facades\DB;

final class StoreFulfillmentQuotes implements FulfillmentQuotes
{
    public function forStores(array $storeIds, ?float $lat, ?float $lng, array $subtotalByStore): array
    {
        if ($storeIds === []) {
            return [];
        }
        $hasPoint = $lat !== null && $lng !== null;
        $rows = DB::table('stores as s')
            ->join('businesses as b', 'b.id', '=', 's.business_id')
            ->leftJoin('vendor_delivery_settings as d', 'd.store_id', '=', 's.id')
            ->whereIn('s.id', $storeIds)
            ->select([
                's.id', 's.business_id', 's.status', 'b.status as business_status', 's.supports_platform_delivery', 's.supports_pickup',
                's.pickup_instructions', 's.address_text', 's.phone', 's.prep_time_minutes', 's.currency',
                'd.is_enabled as vd_enabled', 'd.fee_mode', 'd.flat_fee_amount', 'd.base_fee_amount', 'd.per_km_amount',
                'd.free_over_amount', 'd.currency as vd_currency', 'd.max_distance_km', 'd.delivery_time_min', 'd.delivery_time_max',
            ])
            ->selectRaw('ST_Y(s.location::geometry) AS lat, ST_X(s.location::geometry) AS lng')
            ->when($hasPoint, fn ($q) => $q->selectRaw(
                'ST_Distance(s.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) AS meters', [$lng, $lat]))
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->id] = new StoreFulfillment(
                (int) $r->id,
                $r->status === 'active' && $r->business_status === 'approved',
                (int) $r->prep_time_minutes,
                [
                    O::VENDOR_DELIVERY => $this->vendorDelivery($r, $hasPoint, (int) ($subtotalByStore[(int) $r->id] ?? 0)),
                    O::PICKUP => $r->supports_pickup
                        ? new O(O::PICKUP, true, null, 0, $r->currency, (int) $r->prep_time_minutes, (int) $r->prep_time_minutes)
                        : new O(O::PICKUP, false, 'NOT_OFFERED'),
                    O::PLATFORM_DELIVERY => new O(O::PLATFORM_DELIVERY, false, $r->supports_platform_delivery ? 'NOT_YET_AVAILABLE' : 'NOT_OFFERED'),
                ],
                $r->pickup_instructions !== null ? json_decode($r->pickup_instructions, true) : null,
                $r->address_text,
                $r->phone,
                (float) $r->lat,
                (float) $r->lng,
                (int) $r->business_id,
            );
        }

        return $out;
    }

    private function vendorDelivery(object $r, bool $hasPoint, int $subtotal): O
    {
        if (! $r->vd_enabled) {
            return new O(O::VENDOR_DELIVERY, false, 'NOT_OFFERED');
        }
        if (! $hasPoint) {
            return new O(O::VENDOR_DELIVERY, false, 'ADDRESS_REQUIRED');
        }
        $meters = (int) ceil((float) $r->meters);
        $km = round($meters / 1000, 1);
        if ($meters > (float) $r->max_distance_km * 1000) {
            return new O(O::VENDOR_DELIVERY, false, 'OUT_OF_RANGE', distanceKm: $km);
        }
        $fee = $r->fee_mode === 'flat'
            ? (int) $r->flat_fee_amount
            // base + per-km rate × distance, rounded up to the next minor unit
            : (int) $r->base_fee_amount + intdiv((int) $r->per_km_amount * $meters + 999, 1000);
        if ($r->free_over_amount !== null && $subtotal >= (int) $r->free_over_amount) {
            $fee = 0;
        }
        $eta = (int) $r->prep_time_minutes;

        return new O(O::VENDOR_DELIVERY, true, null, $fee, $r->vd_currency,
            $eta + (int) $r->delivery_time_min, $eta + (int) $r->delivery_time_max, $km);
    }
}
