<?php

namespace App\Modules\Shared\Sms;

interface SmsSender
{
    /** @param string $to E.164 phone number */
    public function send(string $to, string $message): void;
}
