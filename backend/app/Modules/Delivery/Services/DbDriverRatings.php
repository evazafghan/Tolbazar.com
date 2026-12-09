<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Contracts\DeliveredBy;
use App\Modules\Delivery\Contracts\DriverRatings;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Support\Facades\DB;

final class DbDriverRatings implements DriverRatings
{
    public function __construct(private readonly UserDirectory $users) {}

    public function deliveredBy(array $vendorOrderIds): array
    {
        if ($vendorOrderIds === []) {
            return [];
        }
        $rows = DB::table('delivery_jobs as j')
            ->join('delivery_assignments as a', fn ($q) => $q->on('a.delivery_job_id', '=', 'j.id')->where('a.status', 'completed'))
            ->leftJoin('drivers as d', 'd.id', '=', 'a.driver_id')
            ->leftJoin('vendor_drivers as vd', 'vd.id', '=', 'a.vendor_driver_id')
            ->where('j.deliverable_type', 'vendor_order')->whereIn('j.deliverable_id', $vendorOrderIds)
            ->where('j.status', 'delivered')
            ->select('j.id', 'j.uuid', 'j.deliverable_id', 'j.delivered_at', 'a.driver_id', 'a.vendor_driver_id', 'a.business_id',
                'd.uuid as d_uuid', 'd.user_id as d_user', 'vd.uuid as vd_uuid', 'vd.user_id as vd_user', 'vd.name as vd_name')
            ->get();
        $names = $this->users->findMany($rows->pluck('d_user')->filter()->map(fn ($v) => (int) $v)->values()->all());
        $out = [];
        foreach ($rows as $r) {
            $platform = $r->driver_id !== null;
            $out[(int) $r->deliverable_id] = new DeliveredBy(
                (int) $r->id, $r->uuid, (int) $r->deliverable_id,
                $platform ? 'driver' : 'vendor_driver',
                (int) ($platform ? $r->driver_id : $r->vendor_driver_id),
                $platform ? $r->d_uuid : $r->vd_uuid,
                (int) ($platform ? $r->d_user : $r->vd_user),
                $platform ? null : (int) $r->business_id,
                $platform ? ($names[(int) $r->d_user]->name ?? null) : $r->vd_name,
                new \DateTimeImmutable($r->delivered_at),
            );
        }

        return $out;
    }

    public function platformDriverIdForUser(int $userId): ?int
    {
        $id = DB::table('drivers')->where('user_id', $userId)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function recordAggregate(string $driverType, int $driverId, ?float $average, int $count, ?float $score): void
    {
        DB::table($driverType === 'driver' ? 'drivers' : 'vendor_drivers')->where('id', $driverId)
            ->update(['rating_avg' => $average, 'rating_count' => $count, 'rating_score' => $score]);
    }
}
