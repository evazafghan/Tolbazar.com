<?php

namespace App\Modules\Geography\Contracts;

final readonly class ProvinceData
{
    public function __construct(
        public int $id,
        public string $code,
        /** @var array<string,string> name per locale (ps, fa, en) */
        public array $names,
        public bool $isActive,
    ) {}

    public function name(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $this->names[$locale] ?? $this->names['en'] ?? $this->code;
    }

    /** @return array{code:string,name:string} */
    public function toPublicArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name()];
    }
}
