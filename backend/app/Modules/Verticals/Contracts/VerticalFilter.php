<?php

namespace App\Modules\Verticals\Contracts;

use Illuminate\Validation\Rule;

/** Search filters on vertical details, shared by product search and auction browsing. */
final readonly class VerticalFilter
{
    public function __construct(
        public ?string $vertical = null,
        public ?string $make = null,
        public ?int $yearMin = null,
        public ?int $yearMax = null,
        public ?string $fuel = null,
        public ?string $transmission = null,
        public ?string $purpose = null,
        public ?string $propertyType = null,
        public ?int $roomsMin = null,
        public ?int $areaMin = null,
    ) {}

    /** Query-string rules (`vertical`, `make`, `year_min`, …). @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'vertical' => ['sometimes', Rule::in(VerticalDetails::WITH_DETAILS)],
            'make' => ['sometimes', 'string', 'min:2', 'max:40'],
            'year_min' => ['sometimes', 'integer', 'between:1950,2100'],
            'year_max' => ['sometimes', 'integer', 'between:1950,2100'],
            'fuel' => ['sometimes', Rule::in(VerticalDetails::FUELS)],
            'transmission' => ['sometimes', Rule::in(['manual', 'automatic'])],
            'purpose' => ['sometimes', Rule::in(['sale', 'rent'])],
            'property_type' => ['sometimes', Rule::in(VerticalDetails::PROPERTY_TYPES)],
            'rooms_min' => ['sometimes', 'integer', 'between:0,100'],
            'area_min' => ['sometimes', 'integer', 'between:1,10000000'],
        ];
    }

    /** @param array<string, mixed> $data validated with rules() */
    public static function from(array $data): self
    {
        $int = fn (string $k) => isset($data[$k]) ? (int) $data[$k] : null;

        return new self(
            vertical: $data['vertical'] ?? null,
            make: isset($data['make']) ? mb_strtolower(trim((string) $data['make'])) : null,
            yearMin: $int('year_min'),
            yearMax: $int('year_max'),
            fuel: $data['fuel'] ?? null,
            transmission: $data['transmission'] ?? null,
            purpose: $data['purpose'] ?? null,
            propertyType: $data['property_type'] ?? null,
            roomsMin: $int('rooms_min'),
            areaMin: $int('area_min'),
        );
    }

    public function isEmpty(): bool
    {
        return $this == new self;
    }

    public function vehicleFields(): bool
    {
        return $this->make !== null || $this->yearMin !== null || $this->yearMax !== null || $this->fuel !== null || $this->transmission !== null;
    }

    public function propertyFields(): bool
    {
        return $this->purpose !== null || $this->propertyType !== null || $this->roomsMin !== null || $this->areaMin !== null;
    }
}
