<?php

namespace App\Modules\Vendor\Contracts;

final readonly class TenantStore
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $businessId,
        public string $slug,
        /** @var array<string,string> */
        public array $name,
        public string $status,
        public string $currency,
        public int $provinceId,
        public int $minOrderAmount = 0,
    ) {}

    /** @return array{uuid:string,slug:string,name:array<string,string>} */
    public function toRef(): array
    {
        return ['uuid' => $this->uuid, 'slug' => $this->slug, 'name' => $this->name];
    }
}
