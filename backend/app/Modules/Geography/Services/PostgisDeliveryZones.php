<?php

namespace App\Modules\Geography\Services;

use App\Modules\Geography\Contracts\DeliveryZones;
use App\Modules\Geography\Contracts\ZoneData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PostgisDeliveryZones implements DeliveryZones
{
    public function zoneAt(float $lat, float $lng): ?ZoneData
    {
        $row = DB::selectOne(
            'SELECT id, uuid, province_id, name FROM delivery_zones
              WHERE is_active AND ST_Covers(area, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography)
              ORDER BY ST_Area(area) LIMIT 1',
            [$lng, $lat],
        );

        return $row ? $this->data($row) : null;
    }

    public function find(int $id): ?ZoneData
    {
        $row = DB::selectOne('SELECT id, uuid, province_id, name FROM delivery_zones WHERE id = ?', [$id]);

        return $row ? $this->data($row) : null;
    }

    public function findByUuid(string $uuid): ?ZoneData
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }
        $row = DB::selectOne('SELECT id, uuid, province_id, name FROM delivery_zones WHERE uuid = ?', [$uuid]);

        return $row ? $this->data($row) : null;
    }

    private function data(object $row): ZoneData
    {
        return new ZoneData((int) $row->id, $row->uuid, (int) $row->province_id, json_decode($row->name, true));
    }
}
