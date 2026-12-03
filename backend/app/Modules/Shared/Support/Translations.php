<?php

namespace App\Modules\Shared\Support;

use Illuminate\Http\Request;

/**
 * Translatable fields are stored as JSONB {"ps": "...", "fa": "...", "en": "..."}.
 * API responses return the value for the request language, falling back
 * ps → fa → en, or the raw object when the client asks with ?include_translations=1.
 */
final class Translations
{
    public const LOCALES = ['ps', 'fa', 'en'];

    /** @param array<string,string>|null $values */
    public static function resolve(?array $values, ?string $locale = null): ?string
    {
        if (! $values) {
            return null;
        }
        $locale ??= app()->getLocale();
        foreach (array_unique([$locale, 'ps', 'fa', 'en']) as $l) {
            if (isset($values[$l]) && $values[$l] !== '') {
                return $values[$l];
            }
        }

        return null;
    }

    /** @return string|array<string,string>|null */
    public static function present(?array $values, ?Request $request = null)
    {
        $request ??= request();

        return $request?->boolean('include_translations') ? ($values ?: null) : self::resolve($values);
    }

    /** Trims values and drops empty locales. */
    public static function clean(array $values): array
    {
        $out = [];
        foreach (self::LOCALES as $l) {
            if (isset($values[$l]) && is_string($values[$l]) && trim($values[$l]) !== '') {
                $out[$l] = trim($values[$l]);
            }
        }

        return $out;
    }
}
