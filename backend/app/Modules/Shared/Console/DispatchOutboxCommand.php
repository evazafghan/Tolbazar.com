<?php

namespace App\Modules\Shared\Console;

use App\Modules\Shared\Outbox\OutboxDispatcher;
use Illuminate\Console\Command;

final class DispatchOutboxCommand extends Command
{
    protected $signature = 'outbox:dispatch {--limit= : Max events in this run}';

    protected $description = 'Publish pending outbox events to their consumers';

    public function handle(OutboxDispatcher $dispatcher): int
    {
        $limit = $this->option('limit');
        $r = $dispatcher->dispatchPending($limit !== null ? (int) $limit : null);
        $this->info("dispatched={$r['dispatched']} failed={$r['failed']}");

        return self::SUCCESS;
    }
}
