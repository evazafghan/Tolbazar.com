<?php

namespace App\Modules\Delivery\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Position reports from the Driver app (DELIVERY_ENGINE.md §6). Points go to the `driver_locations`
 * history (linked to the courier's current job); the newest point becomes the live position used by
 * dispatch and customer tracking.
 */
final class Locations
{
    /** @param list<array{lat:float,lng:float,accuracy_m?:int|null,recorded_at:string}> $points */
    public function record(Courier $c, array $points): int
    {
        usort($points, fn ($a, $b) => strcmp($a['recorded_at'], $b['recorded_at']));
        $targets = [];
        if ($c->driver !== null && $c->driver->status === 'approved') {
            $targets[] = ['platform', (int) $c->driver->id, 'drivers'];
        }
        foreach ($c->vendorDrivers as $v) {
            $targets[] = ['vendor', (int) $v->id, 'vendor_drivers'];
        }
        if ($targets === []) {
            return 0;
        }
        [$mine, $bind] = $c->assignmentClause();
        $job = DB::selectOne(
            "SELECT j.id FROM delivery_assignments a JOIN delivery_jobs j ON j.id = a.delivery_job_id
              WHERE a.status = 'active' AND $mine ORDER BY (j.status = 'picked_up') DESC, a.assigned_at LIMIT 1", $bind)?->id;

        return DB::transaction(function () use ($points, $targets, $job) {
            foreach ($targets as [$type, $id]) {
                foreach ($points as $p) {
                    DB::insert(
                        'INSERT INTO driver_locations (driver_type, driver_id, delivery_job_id, location, accuracy_m, recorded_at)
                         VALUES (?, ?, ?, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?, ?)',
                        [$type, $id, $job, $p['lng'], $p['lat'], $p['accuracy_m'] ?? null, CarbonImmutable::parse($p['recorded_at'])->utc()],
                    );
                }
            }
            $last = end($points);
            $at = CarbonImmutable::parse($last['recorded_at'])->utc();
            foreach ($targets as [, $id, $table]) {
                DB::update(
                    "UPDATE $table SET last_location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, last_location_at = ?, updated_at = now()
                      WHERE id = ? AND (last_location_at IS NULL OR last_location_at <= ?)",
                    [$last['lng'], $last['lat'], $at, $id, $at],
                );
            }

            return count($points);
        });
    }
}
