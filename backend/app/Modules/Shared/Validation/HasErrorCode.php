<?php

namespace App\Modules\Shared\Validation;

/** Custom validation rules implement this so the API reports a stable error code. */
interface HasErrorCode
{
    public static function errorCode(): string;
}
