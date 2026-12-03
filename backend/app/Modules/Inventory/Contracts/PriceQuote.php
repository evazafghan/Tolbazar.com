<?php

namespace App\Modules\Inventory\Contracts;

final readonly class PriceQuote
{
    public function __construct(
        public int $baseAmount,
        public int $amount,
        public string $currency,
        public ?int $compareAtAmount,
        public ?string $discountUuid,
        public ?string $discountEndsAt,
    ) {}

    public function discountAmount(): int
    {
        return $this->baseAmount - $this->amount;
    }
}
