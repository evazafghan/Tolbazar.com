<?php

namespace App\Modules\Shared\Sms;

/**
 * AUTOMATED TESTS ONLY. Keeps messages in memory so tests can read OTP codes.
 * Refused in production by {@see SmsManager}.
 */
final class ArraySmsSender implements SmsSender
{
    /** @var list<array{to:string,message:string}> */
    public array $sent = [];

    public function send(string $to, string $message): void
    {
        $this->sent[] = ['to' => $to, 'message' => $message];
    }

    public function lastTo(string $to): ?string
    {
        for ($i = count($this->sent) - 1; $i >= 0; $i--) {
            if ($this->sent[$i]['to'] === $to) {
                return $this->sent[$i]['message'];
            }
        }

        return null;
    }
}
