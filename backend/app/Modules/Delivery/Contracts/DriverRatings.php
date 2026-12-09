<?php

namespace App\Modules\Delivery\Contracts;

/** What the Ratings module needs from Delivery: who delivered, and where to store rating aggregates. */
interface DriverRatings
{
    /**
     * The driver who completed the delivered job of each store order (store orders without one are absent).
     *
     * @param  list<int>  $vendorOrderIds
     * @return array<int, DeliveredBy> vendor order id => delivery
     */
    public function deliveredBy(array $vendorOrderIds): array;

    /** The TolBazar driver id of a user (null if they are not one). */
    public function platformDriverIdForUser(int $userId): ?int;

    /** @param string $driverType driver or vendor_driver */
    public function recordAggregate(string $driverType, int $driverId, ?float $average, int $count, ?float $score): void;
}
