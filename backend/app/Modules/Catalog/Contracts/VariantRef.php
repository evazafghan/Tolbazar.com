<?php

namespace App\Modules\Catalog\Contracts;

final readonly class VariantRef
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $sku,
        public bool $isActive,
        public int $productId,
        public string $productUuid,
        public string $productStatus,
        public int $businessId,
        public int $categoryId,
    ) {}

    /** Customers can buy it: product approved and variant active. */
    public function isSellable(): bool
    {
        return $this->isActive && $this->productStatus === 'approved';
    }
}
