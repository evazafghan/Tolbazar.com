<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Shared\Outbox\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Platform dispatch in waves (DELIVERY_ENGINE.md §4). Each wave offers the job to the nearest
 * eligible online drivers for a short time; the radius grows per wave; after the last wave the job
 * is escalated to the admin dispatch queue. Tuning values come from config('tolbazar.delivery').
 */
final class Dispatcher
{
    /** Runs every due wave. Returns the number of jobs advanced. */
    public function tick(): int
    {
        $ids = DB::table('delivery_jobs')->where('status', 'offering')->whereNull('escalated_at')
            // Full precision: the default grammar format drops microseconds.
            ->where(fn ($q) => $q->whereNull('wave_expires_at')->orWhere('wave_expires_at', '<=', now()->utc()->format('Y-m-d H:i:s.uP')))
            ->orderBy('wave_expires_at')->limit(200)->pluck('id');
        $n = 0;
        foreach ($ids as $id) {
            $n += (int) DB::transaction(function () use ($id) {
                $job = DeliveryJob::query()->whereKey($id)->lock('FOR UPDATE SKIP LOCKED')->first();
                if ($job === null || $job->status !== 'offering' || $job->escalated_at !== null
                    || ($job->wave_expires_at !== null && $job->wave_expires_at->isFuture())) {
                    return false;
                }
                $this->advance($job);

                return true;
            });
        }

        return $n;
    }

    /** Expires the current wave and starts the next one (or escalates). Caller holds the job lock. */
    public function advance(DeliveryJob $job): void
    {
        $cfg = config('tolbazar.delivery');
        DB::update("UPDATE delivery_offers SET response = 'expired', responded_at = now() WHERE delivery_job_id = ? AND response = 'pending'", [$job->id]);
        if ($job->wave >= (int) $cfg['max_waves']) {
            $job->forceFill(['escalated_at' => now(), 'wave_expires_at' => null])->save();
            Tracking::record($job->id, 'escalated', 'system', null, ['waves' => $job->wave]);
            Outbox::record('delivery.job_escalated', 'delivery_job', $job->uuid, ['job_uuid' => $job->uuid]);

            return;
        }
        $wave = $job->wave + 1;
        $radiusM = (int) round(1000 * min((float) $cfg['radius_max_km'],
            (float) $cfg['radius_start_km'] + (float) $cfg['radius_step_km'] * ($wave - 1)));
        $ttl = (int) $cfg['offer_ttl_seconds'];

        $candidates = DB::select(
            "SELECT d.id, ceil(ST_Distance(d.last_location, j.pickup_location))::int AS m
               FROM drivers d, delivery_jobs j
              WHERE j.id = ?
                AND d.status = 'approved' AND d.availability = 'online'
                AND d.last_location_at >= now() - make_interval(secs => ?)
                AND ST_DWithin(d.last_location, j.pickup_location, ?)
                AND NOT EXISTS (SELECT 1 FROM delivery_offers o WHERE o.delivery_job_id = j.id AND o.driver_id = d.id)
                AND (SELECT count(*) FROM delivery_assignments a WHERE a.driver_id = d.id AND a.status = 'active') < d.max_concurrent_jobs
              ORDER BY m, d.rating_score DESC NULLS LAST, d.last_job_ended_at ASC NULLS FIRST, d.id
              LIMIT ?",
            [$job->id, (int) $cfg['location_fresh_seconds'], $radiusM, (int) $cfg['wave_size']],
        );
        foreach ($candidates as $c) {
            DB::table('delivery_offers')->insert([
                'uuid' => (string) Str::uuid7(), 'delivery_job_id' => $job->id, 'driver_id' => $c->id,
                'wave' => $wave, 'distance_m' => $c->m, 'expires_at' => now()->addSeconds($ttl),
            ]);
        }
        $job->forceFill(['wave' => $wave, 'wave_expires_at' => now()->addSeconds($ttl)])->save();
        Tracking::record($job->id, 'offered', 'system', null, ['wave' => $wave, 'radius_m' => $radiusM, 'drivers' => count($candidates)]);
    }
}
