<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Contracts\PlatformCouriers;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DbPlatformCouriers implements PlatformCouriers
{
    public function __construct(private readonly UserDirectory $users) {}

    public function idByUuid(string $uuid): ?int
    {
        $id = Str::isUuid($uuid) ? DB::table('drivers')->where('uuid', $uuid)->value('id') : null;

        return $id === null ? null : (int) $id;
    }

    public function summaries(array $ids): array
    {
        $out = [];
        foreach (DB::table('drivers')->whereIn('id', $ids)->get(['id', 'uuid', 'user_id']) as $d) {
            $out[(int) $d->id] = ['uuid' => $d->uuid, 'name' => $this->users->find((int) $d->user_id)?->name];
        }

        return $out;
    }

    public function cashDeliveredOn(string $kabulDate): array
    {
        return collect(DB::select("SELECT j.uuid, j.cod_amount FROM delivery_jobs j
                                    JOIN delivery_assignments a ON a.delivery_job_id = j.id AND a.status = 'completed' AND a.driver_id IS NOT NULL
                                   WHERE j.status = 'delivered' AND j.cod_amount > 0
                                     AND (j.delivered_at AT TIME ZONE 'Asia/Kabul')::date = ?::date", [$kabulDate]))
            ->mapWithKeys(fn ($r) => [$r->uuid => (int) $r->cod_amount])->all();
    }
}
