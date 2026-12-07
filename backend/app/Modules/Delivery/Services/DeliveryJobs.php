<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Geography\Contracts\DeliveryZones;
use App\Modules\Orders\Contracts\DeliverableOrder;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use Illuminate\Support\Facades\DB;

/**
 * Opens and cancels delivery jobs (DELIVERY_ENGINE.md §3). Callers hold a transaction.
 * The money snapshot is taken when the job opens: the fee is what the customer was charged;
 * for platform jobs the commission comes from the current fee rule for the pickup zone.
 */
final class DeliveryJobs
{
    public function __construct(
        private readonly FulfillmentQuotes $stores,
        private readonly DeliveryZones $zones,
        private readonly FeeRules $rules,
        private readonly Dispatcher $dispatcher,
    ) {}

    public static function modeFor(string $method): ?string
    {
        return match ($method) {
            'platform_delivery' => 'platform',
            'vendor_delivery' => 'vendor',
            default => null,
        };
    }

    public function liveFor(int $vendorOrderId, bool $lock = false): ?DeliveryJob
    {
        return DeliveryJob::query()->where('deliverable_type', 'vendor_order')->where('deliverable_id', $vendorOrderId)
            ->whereIn('status', DeliveryJob::LIVE)->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }

    /** Opens the job for a ready delivery order; returns the live job if one is already open. */
    public function open(DeliverableOrder $o, string $actorType = 'system', ?int $actorId = null): ?DeliveryJob
    {
        $mode = self::modeFor($o->method);
        if ($mode === null || $o->status !== 'ready') {
            return null;
        }
        // Serialise openers of the same vendor order (the consumer, a vendor re-dispatch).
        DB::select('SELECT pg_advisory_xact_lock(?, ?)', [8_001, $o->id]);
        if ($live = $this->liveFor($o->id)) {
            return $live;
        }
        $store = $this->stores->forStores([$o->storeId], null, null, [])[$o->storeId] ?? null;
        if ($store === null || $store->lat === null || $store->lng === null) {
            throw ProblemException::make(409, 'STORE_LOCATION_MISSING');
        }
        $meters = FeeRules::distanceM($store->lat, $store->lng, $o->dropoffLat, $o->dropoffLng);
        $zone = $this->zones->zoneAt($store->lat, $store->lng);
        $fee = $o->deliveryFeeAmount;
        $quote = $mode === 'platform' ? $this->rules->quote($zone?->id, $meters) : null;
        $commission = $quote?->commissionOf($fee) ?? 0;

        $job = DeliveryJob::query()->create([
            'deliverable_type' => 'vendor_order', 'deliverable_id' => $o->id, 'deliverable_uuid' => $o->uuid,
            'mode' => $mode, 'business_id' => $o->businessId, 'store_id' => $o->storeId,
            'pickup_location' => DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%F, %F), 4326)::geography', $store->lng, $store->lat)),
            'dropoff_location' => DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%F, %F), 4326)::geography', $o->dropoffLng, $o->dropoffLat)),
            'pickup_zone_id' => $zone?->id, 'distance_m' => $meters,
            'status' => $mode === 'platform' ? 'offering' : 'pending',
            'fee_amount' => $fee,
            'platform_commission_amount' => $mode === 'platform' ? $commission : 0,
            'driver_earning_amount' => $mode === 'platform' ? $fee - $commission : 0,
            'cod_amount' => $o->cashToCollect, 'currency' => $o->currency,
            'delivery_code_hash' => DeliveryCodes::hash($o->uuid, DeliveryCodes::for($o->uuid)),
        ]);
        $job->refresh();
        if ($quote !== null) {
            DB::table('delivery_fee_breakdowns')->insert([
                'delivery_job_id' => $job->id, 'rule_id' => $quote->ruleId, 'base_amount' => $quote->baseAmount,
                'distance_m' => $meters, 'distance_amount' => $quote->distanceAmount, 'surge_amount' => $quote->surgeAmount,
                'total_amount' => $quote->total, 'commission_bps' => $quote->commissionBps,
            ]);
        }
        Tracking::record($job->id, 'created', $actorType, $actorId, ['mode' => $mode]);
        Outbox::record('delivery.job_created', 'delivery_job', $job->uuid, [
            'job_uuid' => $job->uuid, 'vendor_order_uuid' => $o->uuid, 'mode' => $mode,
        ]);
        if ($mode === 'platform') {
            $this->dispatcher->advance($job);
        }

        return $job->refresh();
    }

    /** The vendor order was cancelled before pickup: end the live job. */
    public function cancelFor(int $vendorOrderId, string $reason): void
    {
        $job = $this->liveFor($vendorOrderId, lock: true);
        if ($job === null) {
            return;
        }
        $job->forceFill(['status' => 'cancelled', 'ended_at' => now(), 'end_reason' => mb_substr($reason, 0, 500)])->save();
        DB::update("UPDATE delivery_offers SET response = 'expired', responded_at = now() WHERE delivery_job_id = ? AND response = 'pending'", [$job->id]);
        DB::update("UPDATE delivery_assignments SET status = 'cancelled', ended_at = now() WHERE delivery_job_id = ? AND status = 'active'", [$job->id]);
        Tracking::record($job->id, 'cancelled', 'system', null, ['reason' => $reason]);
    }
}
