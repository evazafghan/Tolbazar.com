<?php

namespace App\Modules\Geography\Contracts;

/** A delivery zone as other modules see it. */
final readonly class ZoneData
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $provinceId,
        /** @var array<string,string> ps / fa / en */
        public array $name,
    ) {}
}
