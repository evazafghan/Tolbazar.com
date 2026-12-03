<?php

namespace App\Modules\Vendor\Contracts;

final readonly class TenantBusiness
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $status,
        public string $role,
        public int $memberId,
        /** @var array<string,string> */
        public array $displayName,
    ) {}

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
