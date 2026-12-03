<?php

namespace App\Modules\Identity\Rules;

use App\Modules\Identity\Services\PhoneNumber;
use App\Modules\Shared\Validation\HasErrorCode;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class AfghanMobile implements HasErrorCode, ValidationRule
{
    public static function errorCode(): string
    {
        return 'PHONE_INVALID';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || PhoneNumber::normalize($value) === null) {
            $fail(self::errorCode());
        }
    }
}
