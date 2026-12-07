<?php

namespace App\Modules\Geography\Contracts;

/** Areas where platform delivery operates (DELIVERY_ENGINE.md §2). */
interface DeliveryZones
{
    /** The smallest active zone that covers the point, or null. */
    public function zoneAt(float $lat, float $lng): ?ZoneData;

    public function find(int $id): ?ZoneData;

    public function findByUuid(string $uuid): ?ZoneData;
}
