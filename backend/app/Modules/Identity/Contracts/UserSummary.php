<?php

namespace App\Modules\Identity\Contracts;

final readonly class UserSummary
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?string $name,
        public ?string $phone,
        public bool $hasPassword,
        public bool $isActive,
        public bool $phoneVerified,
    ) {}

    /** @return array{uuid:string,name:?string,phone:?string} */
    public function toPublicArray(): array
    {
        return ['uuid' => $this->uuid, 'name' => $this->name, 'phone' => $this->phone];
    }
}
