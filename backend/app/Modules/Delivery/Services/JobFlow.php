<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Courier steps of a delivery job (DELIVERY_ENGINE.md §3–§5). Every step locks the job row, so
 * concurrent requests (two drivers accepting, a vendor reassigning while the driver picks up)
 * are serialised; Orders is moved through its contract inside the same transaction.
 */
final class JobFlow
{
    public const FAIL_REASONS = ['customer_unreachable', 'customer_refused', 'address_not_found', 'vehicle_problem', 'other'];

    public function __construct(
        private readonly VendorOrderFulfilment $orders,
        private readonly Dispatcher $dispatcher,
    ) {}

    // ---- platform offers -------------------------------------------------------------

    /** First accept wins; a late or lost accept is 409 OFFER_TAKEN, an old offer 409 OFFER_EXPIRED. */
    public function accept(object $driver, string $offerUuid): DeliveryJob
    {
        return DB::transaction(function () use ($driver, $offerUuid) {
            $offer = DB::selectOne('SELECT * FROM delivery_offers WHERE uuid = ? AND driver_id = ?', [$this->uuid($offerUuid), $driver->id])
                ?? throw ProblemException::make(404, 'NOT_FOUND');
            $job = DeliveryJob::query()->whereKey($offer->delivery_job_id)->lockForUpdate()->firstOrFail();
            $offer = DB::selectOne('SELECT * FROM delivery_offers WHERE id = ? FOR UPDATE', [$offer->id]);
            if ($job->status !== 'offering' || $offer->response === 'accepted') {
                throw ProblemException::make(409, 'OFFER_TAKEN');
            }
            if ($offer->response !== 'pending' || now()->greaterThan($offer->expires_at)) {
                throw ProblemException::make(409, 'OFFER_EXPIRED');
            }
            $this->assertDriverCanTake($driver);
            DB::update("UPDATE delivery_offers SET response = 'accepted', responded_at = now() WHERE id = ?", [$offer->id]);
            $this->assignPlatform($job, (int) $driver->id, null, 'driver', (int) $driver->id);

            return $job->refresh();
        });
    }

    public function reject(object $driver, string $offerUuid): void
    {
        DB::transaction(function () use ($driver, $offerUuid) {
            $offer = DB::selectOne('SELECT * FROM delivery_offers WHERE uuid = ? AND driver_id = ? FOR UPDATE', [$this->uuid($offerUuid), $driver->id])
                ?? throw ProblemException::make(404, 'NOT_FOUND');
            if ($offer->response !== 'pending') {
                return;
            }
            DB::update("UPDATE delivery_offers SET response = 'rejected', responded_at = now() WHERE id = ?", [$offer->id]);
            // Everyone in this wave said no: let the next wave start on the next dispatch run.
            $open = DB::selectOne("SELECT count(*) AS n FROM delivery_offers WHERE delivery_job_id = ? AND wave = ? AND response = 'pending'",
                [$offer->delivery_job_id, $offer->wave])->n;
            if ((int) $open === 0) {
                DB::update("UPDATE delivery_jobs SET wave_expires_at = ?, updated_at = now() WHERE id = ? AND status = 'offering' AND wave = ?",
                    [now()->utc()->format('Y-m-d H:i:s.uP'), $offer->delivery_job_id, $offer->wave]);
            }
        });
    }

    /** Admin dispatch: give a waiting platform job (escalated or still offering) to an approved driver. */
    public function adminAssign(string $jobUuid, object $driver, int $adminUserId): DeliveryJob
    {
        return DB::transaction(function () use ($jobUuid, $driver, $adminUserId) {
            $job = $this->lockJob($jobUuid);
            if (! $job->isPlatform() || ! in_array($job->status, ['offering', 'assigned'], true)) {
                throw ProblemException::make(409, 'JOB_NOT_ASSIGNABLE', ['status' => $job->status]);
            }
            if ($driver->status !== 'approved') {
                throw ProblemException::make(409, 'DRIVER_NOT_APPROVED', ['status' => $driver->status]);
            }
            DB::update("UPDATE delivery_offers SET response = 'expired', responded_at = now() WHERE delivery_job_id = ? AND response = 'pending'", [$job->id]);
            $this->endActiveAssignment($job, 'reassigned');
            $this->assignPlatform($job, (int) $driver->id, $adminUserId, 'admin', $adminUserId);

            return $job->refresh();
        });
    }

    // ---- vendor delivery -------------------------------------------------------------

    /** The store assigns (or reassigns, before pickup) one of its own active drivers. */
    public function vendorAssign(DeliveryJob $job, object $vendorDriver, int $staffUserId): DeliveryJob
    {
        return DB::transaction(function () use ($job, $vendorDriver, $staffUserId) {
            $job = DeliveryJob::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();
            if ($job->mode !== 'vendor' || ! in_array($job->status, ['pending', 'assigned'], true)) {
                throw ProblemException::make(409, 'JOB_NOT_ASSIGNABLE', ['status' => $job->status]);
            }
            if ((int) $vendorDriver->business_id !== (int) $job->business_id) {
                throw ProblemException::make(404, 'NOT_FOUND'); // never reached via the API (tenancy); the DB refuses it too
            }
            if ($vendorDriver->status !== 'active') {
                throw ProblemException::make(409, 'DRIVER_INACTIVE');
            }
            $this->endActiveAssignment($job, 'reassigned');
            DeliveryAssignment::query()->create([
                'delivery_job_id' => $job->id, 'vendor_driver_id' => $vendorDriver->id, 'business_id' => $job->business_id,
                'assigned_by' => $staffUserId, 'status' => 'active', 'assigned_at' => now(),
            ]);
            $job->forceFill(['status' => 'assigned', 'assigned_at' => now()])->save();
            Tracking::record($job->id, 'assigned', 'vendor', $staffUserId, ['courier' => 'vendor_driver']);

            return $job->refresh();
        });
    }

    // ---- courier steps -------------------------------------------------------------

    public function arrivedPickup(Courier $c, string $jobUuid): DeliveryJob
    {
        return $this->step($c, $jobUuid, ['assigned'], function (DeliveryJob $job, object $a) {
            Tracking::record($job->id, 'arrived_pickup', ...$this->actor($a));
        });
    }

    public function pickedUp(Courier $c, string $jobUuid): DeliveryJob
    {
        return $this->step($c, $jobUuid, ['assigned'], function (DeliveryJob $job, object $a) use ($c) {
            $job->forceFill(['status' => 'picked_up', 'picked_up_at' => now()])->save();
            Tracking::record($job->id, 'picked_up', ...$this->actor($a));
            $this->orders->outForDelivery((int) $job->deliverable_id, 'driver', $c->userId);
        });
    }

    public function arrivedDropoff(Courier $c, string $jobUuid): DeliveryJob
    {
        return $this->step($c, $jobUuid, ['picked_up'], function (DeliveryJob $job, object $a) {
            Tracking::record($job->id, 'arrived_dropoff', ...$this->actor($a));
        });
    }

    /** The customer's six-digit code is the proof of delivery. Wrong codes count; too many lock the job. */
    public function deliver(Courier $c, string $jobUuid, string $code): DeliveryJob
    {
        $limit = (int) config('tolbazar.delivery.code_attempts');
        $wrong = null;
        $job = $this->step($c, $jobUuid, ['picked_up'], function (DeliveryJob $job, object $a) use ($c, $code, $limit, &$wrong) {
            if ($job->code_attempts >= $limit) {
                throw ProblemException::make(429, 'DELIVERY_CODE_LOCKED');
            }
            if (! DeliveryCodes::matches($job->deliverable_uuid, $job->delivery_code_hash, $code)) {
                $job->forceFill(['code_attempts' => $job->code_attempts + 1])->save();
                $wrong = max(0, $limit - $job->code_attempts);

                return; // committed, then reported below
            }
            $job->forceFill(['status' => 'delivered', 'delivered_at' => now(), 'ended_at' => now()])->save();
            DB::update("UPDATE delivery_assignments SET status = 'completed', ended_at = now() WHERE id = ?", [$a->id]);
            [$actorType, $actorId] = $this->actor($a);
            DB::table('delivery_proofs')->insert(['delivery_job_id' => $job->id, 'type' => 'otp', 'actor_type' => $actorType, 'actor_id' => $actorId]);
            Tracking::record($job->id, 'delivered', $actorType, $actorId);
            if ($a->driver_id !== null) {
                // Pending earning; posted to the ledger and paid out in Phase 9.
                DB::table('driver_earnings')->insert([
                    'driver_id' => $a->driver_id, 'delivery_job_id' => $job->id, 'gross_amount' => $job->fee_amount,
                    'commission_amount' => $job->platform_commission_amount, 'net_amount' => $job->driver_earning_amount,
                    'cod_collected' => $job->cod_amount, 'currency' => $job->currency,
                ]);
                DB::update('UPDATE drivers SET last_job_ended_at = now(), updated_at = now() WHERE id = ?', [$a->driver_id]);
            }
            $this->orders->delivered((int) $job->deliverable_id, 'driver', $c->userId);
            Outbox::record('delivery.job_delivered', 'delivery_job', $job->uuid, [
                'job_uuid' => $job->uuid, 'vendor_order_uuid' => $job->deliverable_uuid, 'mode' => $job->mode,
                'courier' => $a->driver_id !== null ? 'platform' : 'vendor', 'driver_id' => $a->driver_id,
                'fee' => $job->fee_amount, 'commission' => $job->platform_commission_amount,
                'driver_earning' => $job->driver_earning_amount, 'cod' => $job->cod_amount, 'currency' => $job->currency,
            ]);
        });
        if ($wrong !== null) {
            throw $wrong === 0 ? ProblemException::make(429, 'DELIVERY_CODE_LOCKED') : ProblemException::make(422, 'DELIVERY_CODE_INVALID', ['attempts_left' => $wrong]);
        }

        return $job;
    }

    /** After pickup the delivery could not be completed: the goods go back to the store. */
    public function fail(Courier $c, string $jobUuid, string $reasonCode, ?string $note): DeliveryJob
    {
        return $this->step($c, $jobUuid, ['picked_up'], function (DeliveryJob $job, object $a) use ($c, $reasonCode, $note) {
            $reason = $reasonCode.($note ? ': '.$note : '');
            $job->forceFill(['status' => 'failed', 'ended_at' => now(), 'end_reason' => mb_substr($reason, 0, 500)])->save();
            DB::update("UPDATE delivery_assignments SET status = 'completed', ended_at = now() WHERE id = ?", [$a->id]);
            Tracking::record($job->id, 'failed', ...[...$this->actor($a), ['reason_code' => $reasonCode]]);
            if ($a->driver_id !== null) {
                DB::update('UPDATE drivers SET last_job_ended_at = now(), updated_at = now() WHERE id = ?', [$a->driver_id]);
            }
            $this->orders->backToReady((int) $job->deliverable_id, 'driver', $c->userId, 'delivery_failed: '.$reason);
        });
    }

    /** Before pickup a courier can hand the job back: platform jobs are offered again, vendor jobs wait for the store. */
    public function release(Courier $c, string $jobUuid): DeliveryJob
    {
        return $this->step($c, $jobUuid, ['assigned'], function (DeliveryJob $job, object $a) {
            DB::update("UPDATE delivery_assignments SET status = 'reassigned', ended_at = now() WHERE id = ?", [$a->id]);
            Tracking::record($job->id, 'reassigned', ...[...$this->actor($a), ['by' => 'courier']]);
            if ($job->isPlatform()) {
                $job->forceFill(['status' => 'offering', 'wave' => 0, 'wave_expires_at' => null, 'escalated_at' => null, 'assigned_at' => null])->save();
                $this->dispatcher->advance($job);
            } else {
                $job->forceFill(['status' => 'pending', 'assigned_at' => null])->save();
            }
        });
    }

    // ---- helpers ---------------------------------------------------------------------

    /** Courier's own active job; another courier's job is 404. */
    private function step(Courier $c, string $jobUuid, array $from, callable $fn): DeliveryJob
    {
        return DB::transaction(function () use ($c, $jobUuid, $from, $fn) {
            $job = $this->lockJob($jobUuid);
            [$mine, $bind] = $c->assignmentClause();
            $a = DB::selectOne("SELECT * FROM delivery_assignments a WHERE a.delivery_job_id = ? AND a.status = 'active' AND $mine",
                [$job->id, ...$bind]) ?? throw ProblemException::make(404, 'NOT_FOUND');
            if (! in_array($job->status, $from, true)) {
                throw ProblemException::make(409, 'TRANSITION_NOT_ALLOWED', ['status' => $job->status]);
            }
            $fn($job, $a);

            return $job->refresh();
        });
    }

    private function lockJob(string $uuid): DeliveryJob
    {
        return DeliveryJob::query()->where('uuid', $this->uuid($uuid))->lockForUpdate()->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function assignPlatform(DeliveryJob $job, int $driverId, ?int $assignedBy, string $actorType, int $actorId): void
    {
        DeliveryAssignment::query()->create([
            'delivery_job_id' => $job->id, 'driver_id' => $driverId, 'assigned_by' => $assignedBy,
            'status' => 'active', 'assigned_at' => now(),
        ]);
        DB::update("UPDATE delivery_offers SET response = 'expired', responded_at = now() WHERE delivery_job_id = ? AND response = 'pending'", [$job->id]);
        $job->forceFill(['status' => 'assigned', 'assigned_at' => now(), 'wave_expires_at' => null])->save();
        Tracking::record($job->id, 'assigned', $actorType, $actorId, ['courier' => 'platform']);
    }

    private function endActiveAssignment(DeliveryJob $job, string $as): void
    {
        $n = DB::update("UPDATE delivery_assignments SET status = ?, ended_at = now() WHERE delivery_job_id = ? AND status = 'active'", [$as, $job->id]);
        if ($n > 0) {
            Tracking::record($job->id, 'reassigned', 'system');
        }
    }

    private function assertDriverCanTake(object $driver): void
    {
        $d = DB::selectOne('SELECT status, max_concurrent_jobs, (SELECT count(*) FROM delivery_assignments a WHERE a.driver_id = d.id AND a.status = \'active\') AS active
                              FROM drivers d WHERE id = ? FOR UPDATE', [$driver->id]);
        if ($d->status !== 'approved') {
            throw ProblemException::make(403, 'DRIVER_NOT_APPROVED', ['status' => $d->status]);
        }
        if ((int) $d->active >= (int) $d->max_concurrent_jobs) {
            throw ProblemException::make(409, 'DRIVER_AT_CAPACITY');
        }
    }

    /** @return array{0:string,1:int} actor type and id for tracking rows */
    private function actor(object $a): array
    {
        return $a->driver_id !== null ? ['driver', (int) $a->driver_id] : ['vendor_driver', (int) $a->vendor_driver_id];
    }

    private function uuid(string $v): ?string
    {
        return Str::isUuid($v) ? $v : null;
    }
}
