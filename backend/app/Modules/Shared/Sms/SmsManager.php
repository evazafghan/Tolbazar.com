<?php

namespace App\Modules\Shared\Sms;

use Illuminate\Contracts\Foundation\Application;
use RuntimeException;

/**
 * Resolves the configured SMS driver. Non-delivering drivers (log, array) are
 * refused in production so a misconfiguration can never silently drop OTPs
 * (CLAUDE.md rule 10: no fake functionality in production).
 */
final class SmsManager
{
    private const NON_DELIVERING = ['log', 'array'];

    public static function make(Application $app): SmsSender
    {
        $driver = (string) config('tolbazar.sms.driver');

        if (in_array($driver, self::NON_DELIVERING, true) && $app->environment('production')) {
            throw new RuntimeException("SMS driver [$driver] is for development/testing only and is refused in production. Configure a real SMS provider.");
        }

        return match ($driver) {
            'log' => new LogSmsSender,
            'array' => new ArraySmsSender,
            default => throw new RuntimeException("SMS driver [$driver] is not implemented yet. The provider is chosen by the owner (see DEVELOPMENT_STATUS.md)."),
        };
    }
}
