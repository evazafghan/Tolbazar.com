<?php

namespace App\Modules\Vendor\Contracts;

/** One way a store can fulfil a vendor order, for a given drop-off point. */
final readonly class FulfillmentOption
{
    public const PLATFORM_DELIVERY = 'platform_delivery';

    public const VENDOR_DELIVERY = 'vendor_delivery';

    public const PICKUP = 'pickup';

    public const METHODS = [self::VENDOR_DELIVERY, self::PICKUP, self::PLATFORM_DELIVERY];

    public function __construct(
        public string $method,
        public bool $available,
        /** Why it is unavailable: NOT_OFFERED, NOT_YET_AVAILABLE, ADDRESS_REQUIRED, OUT_OF_RANGE (store's own radius), OUT_OF_AREA (outside the platform delivery zones) */
        public ?string $reason = null,
        public ?int $feeAmount = null,
        public ?string $currency = null,
        public ?int $etaMinMinutes = null,
        public ?int $etaMaxMinutes = null,
        public ?float $distanceKm = null,
    ) {}
}
