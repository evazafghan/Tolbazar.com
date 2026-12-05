<?php

namespace App\Modules\Identity\Contracts;

/** A customer's saved address, as copied onto an order (the order keeps its own snapshot). */
final readonly class AddressSnapshot
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?string $label,
        public string $recipientName,
        public string $recipientPhone,
        public int $provinceId,
        public ?int $districtId,
        public ?int $neighborhoodId,
        public string $landmark,
        public ?string $addressLine,
        public float $lat,
        public float $lng,
    ) {}
}
