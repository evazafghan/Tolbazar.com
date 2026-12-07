<?php

namespace App\Modules\Orders\Contracts;

/** A vendor order as the delivery engine needs it (read-only snapshot). */
final readonly class DeliverableOrder
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $number,
        public string $orderUuid,
        public int $customerUserId,
        public int $businessId,
        public int $storeId,
        /** platform_delivery | vendor_delivery | pickup */
        public string $method,
        public string $status,
        public int $deliveryFeeAmount,
        /** Cash the courier collects (cash on delivery: the vendor order total). */
        public int $cashToCollect,
        public string $currency,
        public float $dropoffLat,
        public float $dropoffLng,
        public string $recipientName,
        public string $recipientPhone,
        public string $landmark,
        public ?string $addressLine,
        public int $provinceId,
        public ?int $etaMaxMinutes,
    ) {}
}
