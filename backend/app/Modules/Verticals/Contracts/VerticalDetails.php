<?php

namespace App\Modules\Verticals\Contracts;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Structured details of real estate, vehicle and handicraft listings (RATING_SYSTEM.md Part B).
 * A listing is a product or an auction ($parent 'product' | 'auction'); its category's vertical
 * decides which details it has.
 */
interface VerticalDetails
{
    /** Category verticals that carry details. */
    public const WITH_DETAILS = ['real_estate', 'vehicles', 'handicrafts'];

    public const PROPERTY_TYPES = ['house', 'apartment', 'land', 'shop', 'office', 'other'];

    public const FUELS = ['petrol', 'diesel', 'hybrid', 'electric', 'lpg', 'cng'];

    public function needsDetails(?string $vertical): bool;

    /** Store products of this vertical are enquiry-only (config `tolbazar.verticals.enquiry_only`). */
    public function enquiryOnly(?string $vertical): bool;

    /**
     * Validates `details` for $vertical; errors are reported under `details.*`.
     *
     * @return array<string, mixed> columns
     *
     * @throws ValidationException
     */
    public function validate(string $vertical, mixed $input, string $parent): array;

    /** Stores the listing's details and removes any of another vertical. True when something changed. */
    public function put(string $parent, int $parentId, string $vertical, array $columns): bool;

    /** Removes the listing's details (its category left the verticals). True when something was removed. */
    public function clear(string $parent, int $parentId): bool;

    public function has(string $parent, int $parentId, string $vertical): bool;

    /**
     * Details for display, keyed by parent id. The VIN only when $private (seller, moderators).
     *
     * @param  list<int>  $parentIds
     * @return array<int, array<string, mixed>>
     */
    public function present(string $parent, array $parentIds, bool $private = false): array;

    /** Ids of listings ($parent) whose details match, as a sub-query; null when the filter is empty. */
    public function matching(string $parent, VerticalFilter $filter): ?Builder;
}
