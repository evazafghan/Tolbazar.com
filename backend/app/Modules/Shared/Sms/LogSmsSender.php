<?php

namespace App\Modules\Shared\Sms;

use Illuminate\Support\Facades\Log;

/**
 * DEVELOPMENT ONLY. Writes SMS messages (including OTP codes) to the log instead of
 * sending them. Refused in production by {@see SmsManager}.
 */
final class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::channel(config('logging.channels.sms') ? 'sms' : null)
            ->info('[DEV SMS — not sent]', ['to' => $to, 'message' => $message]);
    }
}
