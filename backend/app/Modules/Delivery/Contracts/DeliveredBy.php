<?php

namespace App\Modules\Delivery\Contracts;

/** Who delivered a store order (RATING_SYSTEM.md §A1): a TolBazar driver or the store's own driver. */
final readonly class DeliveredBy
{
    public function __construct(
        public int $jobId,
        public string $jobUuid,
        public int $vendorOrderId,
        /** driver (TolBazar) or vendor_driver (the store's own). */
        public string $driverType,
        public int $driverId,
        public string $driverUuid,
        public int $driverUserId,
        /** The vendor driver's business (null for TolBazar drivers). */
        public ?int $businessId,
        public ?string $name,
        public \DateTimeImmutable $deliveredAt,
    ) {}
}
