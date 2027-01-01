<?php

namespace App\Modules\Shared\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A year that is not in the future (this year in Kabul or earlier).
 *
 * Use this instead of "max:<this year>": the OpenAPI export turns that into a fixed number in the
 * committed spec, which went stale (and failed CI) every 1 January.
 */
final class NotAfterThisYear implements HasErrorCode, ValidationRule
{
    public static function errorCode(): string
    {
        return 'MAX';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_numeric($value) && (int) $value > (int) now('Asia/Kabul')->year) {
            $fail(self::errorCode());
        }
    }
}
