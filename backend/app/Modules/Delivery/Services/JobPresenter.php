<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * JSON shapes for delivery jobs. Redaction (DELIVERY_ENGINE.md §4): an offer shows the store, the
 * drop-off province and distance, the earning and the cash to collect; the recipient, phone, landmark
 * and exact point are shown only to the assigned courier and only while the job is live.
 */
final class JobPresenter
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly FulfillmentQuotes $stores,
        private readonly VendorOrderFulfilment $orders,
        private readonly GeoDirectory $geo,
        private readonly UserDirectory $users,
    ) {}

    public function offer(object $offer, DeliveryJob $job): array
    {
        $o = $this->orders->find((int) $job->deliverable_id);

        return [
            'uuid' => $offer->uuid,
            'expires_at' => $this->iso($offer->expires_at),
            'wave' => (int) $offer->wave,
            'distance_to_pickup_m' => (int) $offer->distance_m,
            'job' => [
                'uuid' => $job->uuid,
                'distance_m' => $job->distance_m,
                'store' => $this->store($job, false),
                'dropoff' => ['province' => $o ? $this->geo->provinceById($o->provinceId)?->toPublicArray() : null],
                'earning' => $this->money($job->driver_earning_amount, $job->currency),
                'cash_to_collect' => $this->money($job->cod_amount, $job->currency),
            ],
        ];
    }

    /** For the assigned courier (driver app) and for the store's staff. */
    public function job(DeliveryJob $job, bool $forCourier = true): array
    {
        $o = $this->orders->find((int) $job->deliverable_id);
        $live = in_array($job->status, DeliveryJob::LIVE, true);
        $points = DB::selectOne('SELECT ST_Y(pickup_location::geometry) AS plat, ST_X(pickup_location::geometry) AS plng,
                                        ST_Y(dropoff_location::geometry) AS dlat, ST_X(dropoff_location::geometry) AS dlng
                                   FROM delivery_jobs WHERE id = ?', [$job->id]);
        $a = DB::selectOne('SELECT a.uuid, a.driver_id, a.vendor_driver_id, a.status, a.assigned_at, vd.uuid AS vd_uuid, vd.name AS vd_name
                              FROM delivery_assignments a LEFT JOIN vendor_drivers vd ON vd.id = a.vendor_driver_id
                             WHERE a.delivery_job_id = ? ORDER BY a.id DESC LIMIT 1', [$job->id]);

        return [
            'uuid' => $job->uuid,
            'mode' => $job->mode,
            'status' => $job->status,
            'vendor_order' => $o ? ['uuid' => $o->uuid, 'number' => $o->number, 'status' => $o->status] : null,
            'store' => $this->store($job, true) + ['location' => ['lat' => (float) $points->plat, 'lng' => (float) $points->plng]],
            'dropoff' => [
                'province' => $o ? $this->geo->provinceById($o->provinceId)?->toPublicArray() : null,
                // Contact details only while the job is live.
                'recipient_name' => $live && $o ? $o->recipientName : null,
                'recipient_phone' => $live && $o ? $o->recipientPhone : null,
                'landmark' => $live && $o ? $o->landmark : null,
                'address_line' => $live && $o ? $o->addressLine : null,
                'location' => $live ? ['lat' => (float) $points->dlat, 'lng' => (float) $points->dlng] : null,
            ],
            'distance_m' => $job->distance_m,
            'cash_to_collect' => $this->money($job->cod_amount, $job->currency),
            'fee' => $this->money($job->fee_amount, $job->currency),
            'earning' => $job->mode === 'platform' && $forCourier ? $this->money($job->driver_earning_amount, $job->currency) : null,
            'wave' => $job->mode === 'platform' ? $job->wave : null,
            'escalated' => $job->escalated_at !== null,
            'courier' => $forCourier || $a === null || $a->status !== 'active' ? null : ($a->vendor_driver_id !== null
                ? ['type' => 'vendor', 'uuid' => $a->vd_uuid, 'name' => $a->vd_name]
                : ['type' => 'platform', 'name' => $this->driverName((int) $a->driver_id)]),
            'code_attempts_left' => $job->status === 'picked_up' ? max(0, (int) config('tolbazar.delivery.code_attempts') - $job->code_attempts) : null,
            'assigned_at' => $job->assigned_at?->toIso8601ZuluString(),
            'picked_up_at' => $job->picked_up_at?->toIso8601ZuluString(),
            'delivered_at' => $job->delivered_at?->toIso8601ZuluString(),
            'ended_at' => $job->ended_at?->toIso8601ZuluString(),
            'created_at' => $job->created_at?->toIso8601ZuluString(),
        ];
    }

    /** Customer tracking: status, timeline, courier's first name and vehicle, live position while on the way, the code. */
    public function tracking(?DeliveryJob $job, string $vendorOrderUuid, string $vendorOrderStatus): array
    {
        $courier = null;
        $position = null;
        $events = [];
        if ($job !== null) {
            $a = DB::selectOne("SELECT driver_id, vendor_driver_id FROM delivery_assignments WHERE delivery_job_id = ? AND status IN ('active','completed') ORDER BY id DESC LIMIT 1", [$job->id]);
            if ($a !== null) {
                $c = $a->driver_id !== null
                    ? DB::selectOne('SELECT user_id, vehicle_type, ST_Y(last_location::geometry) AS lat, ST_X(last_location::geometry) AS lng, last_location_at FROM drivers WHERE id = ?', [$a->driver_id])
                    : DB::selectOne('SELECT name, vehicle_type, ST_Y(last_location::geometry) AS lat, ST_X(last_location::geometry) AS lng, last_location_at FROM vendor_drivers WHERE id = ?', [$a->vendor_driver_id]);
                $name = $a->driver_id !== null ? $this->driverName((int) $a->driver_id) : $c->name;
                $courier = ['name' => $this->firstName($name), 'vehicle_type' => $c->vehicle_type];
                $fresh = $c->last_location_at !== null && now()->diffInSeconds($c->last_location_at, true) <= (int) config('tolbazar.delivery.location_fresh_seconds');
                if ($job->status === 'picked_up' && $c->lat !== null && $fresh) {
                    $position = ['lat' => round((float) $c->lat, 5), 'lng' => round((float) $c->lng, 5), 'at' => $this->iso($c->last_location_at)];
                }
            }
            $events = array_map(fn ($e) => ['type' => $e->type, 'at' => $this->iso($e->created_at)], DB::select(
                "SELECT type, created_at FROM delivery_tracking_events WHERE delivery_job_id = ?
                    AND type IN ('created','assigned','picked_up','arrived_dropoff','delivered','failed','cancelled') ORDER BY id",
                [$job->id]));
        }
        $onTheWay = in_array($vendorOrderStatus, ['ready', 'out_for_delivery'], true) && ($job === null || in_array($job->status, DeliveryJob::LIVE, true));

        return [
            'vendor_order' => ['uuid' => $vendorOrderUuid, 'status' => $vendorOrderStatus],
            'job' => $job ? ['uuid' => $job->uuid, 'mode' => $job->mode, 'status' => $job->status] : null,
            'courier' => $courier,
            'courier_position' => $position,
            // Read it to the courier at the door. Shown only while the order is on its way.
            'delivery_code' => $onTheWay ? DeliveryCodes::for($vendorOrderUuid) : null,
            'events' => $events,
        ];
    }

    private function store(DeliveryJob $job, bool $details): array
    {
        $s = $this->tenancy->storeById((int) $job->store_id);
        $out = ['uuid' => $s?->uuid, 'name' => $s?->name, 'province' => $s ? $this->geo->provinceById($s->provinceId)?->toPublicArray() : null];
        if ($details) {
            $f = $this->stores->forStores([(int) $job->store_id], null, null, [])[(int) $job->store_id] ?? null;
            $out += ['address' => $f?->addressText, 'phone' => $f?->phone];
        }

        return $out;
    }

    private function driverName(int $driverId): ?string
    {
        $uid = DB::table('drivers')->where('id', $driverId)->value('user_id');

        return $uid ? $this->users->find((int) $uid)?->name : null;
    }

    private function firstName(?string $name): ?string
    {
        return $name === null ? null : explode(' ', trim($name))[0];
    }

    private function money(int $amount, string $currency): ?array
    {
        return MoneyPresenter::present($amount, $currency);
    }

    private function iso(mixed $t): ?string
    {
        return $t === null ? null : CarbonImmutable::parse($t)->utc()->toIso8601ZuluString();
    }
}
