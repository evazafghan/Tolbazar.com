<?php

namespace App\Modules\Search\Contracts;

/** Live state of one offer as a customer would see it. */
final readonly class OfferListing
{
    public function __construct(
        public int $offerId,
        public string $offerUuid,
        public int $storeId,
        public bool $visible,
        /** null = stock not tracked (always available) */
        public ?int $available,
        public ?int $maxPerOrder,
        public int $priceAmount,
        public string $currency,
        /** Customer-facing listing (same shape as GET /products items); null when not visible */
        public ?array $listing,
    ) {}
}
