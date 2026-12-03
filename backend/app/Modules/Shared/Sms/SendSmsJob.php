<?php

namespace App\Modules\Shared\Sms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

final class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public array $backoff = [5, 20];

    public function __construct(public readonly string $to, public readonly string $message)
    {
        $this->onQueue('sms');
        $this->afterCommit();
    }

    public function handle(SmsSender $sms): void
    {
        $sms->send($this->to, $this->message);
    }
}
