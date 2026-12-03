<?php

namespace App\Modules\Shared\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Input for a translatable field: an object with at least one of ps / fa / en,
 * each a string up to $max characters. Unknown keys are rejected.
 */
final class TranslatableText implements HasErrorCode, ValidationRule
{
    public function __construct(private readonly int $max = 255, private readonly int $min = 1) {}

    public static function errorCode(): string
    {
        return 'TRANSLATABLE_INVALID';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value) || $value === [] || array_is_list($value)) {
            $fail(self::errorCode());

            return;
        }
        $filled = 0;
        foreach ($value as $locale => $text) {
            if (! in_array($locale, ['ps', 'fa', 'en'], true) || ! (is_string($text) || $text === null)) {
                $fail(self::errorCode());

                return;
            }
            $len = mb_strlen(trim((string) $text));
            if ($len > $this->max || ($len > 0 && $len < $this->min)) {
                $fail(self::errorCode());

                return;
            }
            $filled += $len > 0 ? 1 : 0;
        }
        if ($filled === 0) {
            $fail(self::errorCode());
        }
    }
}
