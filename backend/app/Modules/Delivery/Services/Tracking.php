<?php

namespace App\Modules\Delivery\Services;

use Illuminate\Support\Facades\DB;

/** Appends to `delivery_tracking_events` (append-only). */
final class Tracking
{
    /** @param array<string,mixed> $meta */
    public static function record(int $jobId, string $type, string $actorType, ?int $actorId = null, array $meta = [],
        ?float $lat = null, ?float $lng = null): void
    {
        DB::insert(
            'INSERT INTO delivery_tracking_events (delivery_job_id, type, actor_type, actor_id, meta, location)
             VALUES (?, ?, ?, ?, ?::jsonb, CASE WHEN ?::float8 IS NULL THEN NULL ELSE ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography END)',
            [$jobId, $type, $actorType, $actorId, json_encode((object) $meta), $lat, $lng, $lat],
        );
    }
}
