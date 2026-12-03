<?php

namespace App\Modules\Shared\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** A JSONB object column read as an associative array; an empty value is stored as {} (never []). */
final class JsonObject implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return $value === null ? null : (json_decode($value, true) ?: []);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : json_encode((object) $value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
