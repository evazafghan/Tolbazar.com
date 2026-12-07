<?php

namespace App\Modules\Delivery\Console;

use App\Modules\Delivery\Services\Dispatcher;
use Illuminate\Console\Command;

/** Starts the next offer wave of every platform job whose wave expired (scheduled every 10 s). */
final class DispatchCommand extends Command
{
    protected $signature = 'delivery:dispatch';

    protected $description = 'Advance platform delivery offer waves and escalate unclaimed jobs';

    public function handle(Dispatcher $dispatcher): int
    {
        $n = $dispatcher->tick();
        if ($n > 0) {
            $this->info("advanced $n job(s)");
        }

        return self::SUCCESS;
    }
}
