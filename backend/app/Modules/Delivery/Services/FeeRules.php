<?php

namespace App\Modules\Delivery\Services;

use Illuminate\Support\Facades\DB;

/**
 * Prices platform delivery from `delivery_fee_rules` (CLAUDE.md rule 5: never hardcoded).
 * The rule for the pickup zone wins over an all-zones rule; then the highest priority, then the newest.
 * Fee = base + per-km × distance (rounded up to the minor unit), clamped to min/max, plus surge.
 */
final class FeeRules
{
    public function quote(?int $zoneId, int $distanceM): ?FeeQuote
    {
        $r = DB::selectOne(
            'SELECT id, base_amount, per_km_amount, min_amount, max_amount, surge_bps, platform_commission_bps, currency
               FROM delivery_fee_rules
              WHERE is_active AND valid_from <= now() AND (valid_to IS NULL OR valid_to > now())
                AND (zone_id IS NULL OR zone_id = ?)
              ORDER BY (zone_id IS NOT NULL) DESC, priority DESC, id DESC
              LIMIT 1',
            [$zoneId],
        );
        if ($r === null) {
            return null;
        }
        $distanceAmount = intdiv((int) $r->per_km_amount * $distanceM + 999, 1000);
        $fee = max((int) $r->min_amount, (int) $r->base_amount + $distanceAmount);
        if ($r->max_amount !== null) {
            $fee = min($fee, (int) $r->max_amount);
        }
        $surge = intdiv($fee * (int) $r->surge_bps + 9_999, 10_000);

        return new FeeQuote((int) $r->id, $distanceM, (int) $r->base_amount, $distanceAmount, $surge, $fee + $surge,
            (int) $r->platform_commission_bps, $r->currency);
    }

    /** Distance in whole metres between two points (PostGIS, on the spheroid). */
    public static function distanceM(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        return (int) ceil((float) DB::selectOne(
            'SELECT ST_Distance(ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) AS m',
            [$lng1, $lat1, $lng2, $lat2],
        )->m);
    }
}
