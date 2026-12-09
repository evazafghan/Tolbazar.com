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
        // For order snapshots (Phase 7)
        public int $businessId = 0,
        public int $productId = 0,
        public int $variantId = 0,
        /** Price before the vendor discount; $priceAmount is what the customer pays */
        public int $baseAmount = 0,
        public ?string $discountUuid = null,
        /** @var array<string,string> product name in every locale */
        public array $productName = [],
        /** @var array<string,string> */
        public array $variantAttributes = [],
        public ?string $productUuid = null,
        public ?string $variantUuid = null,
        /** Real estate and vehicles: customers contact the store; never in a cart or an order. */
        public bool $enquiryOnly = false,
    ) {}

    /** Vendor discount per unit. */
    public function unitDiscount(): int
    {
        return max(0, $this->baseAmount - $this->priceAmount);
    }
}
