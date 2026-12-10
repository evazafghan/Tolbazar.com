<?php

namespace App\Modules\Orders\Contracts;

/** A customer's store order as the Ratings module needs it (RATING_SYSTEM.md §A1). */
final readonly class RatableOrder
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $number,
        public int $customerId,
        public int $storeId,
        public int $businessId,
        public string $status,
        public string $method,
        public ?\DateTimeImmutable $completedAt,
    ) {}
}
