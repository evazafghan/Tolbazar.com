<?php

namespace App\Modules\Shared\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Public identifiers are UUIDv7 (time-ordered). Internal BIGINT ids are never exposed:
 * route binding uses `uuid`, and `id` is hidden from serialization.
 */
trait HasPublicUuid
{
    public static function bootHasPublicUuid(): void
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid7();
            }
        });
    }

    public function initializeHasPublicUuid(): void
    {
        $this->makeHidden('id');
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** Invalid UUIDs resolve to "not found" instead of a database error. */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if (($field ?? $this->getRouteKeyName()) === 'uuid' && ! Str::isUuid((string) $value)) {
            return $query->whereRaw('false');
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }
}
