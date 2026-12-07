<?php

namespace App\Modules\Auctions\Console;

use App\Modules\Auctions\Services\AuctionWorkflow;
use Illuminate\Console\Command;

final class StartDueCommand extends Command
{
    protected $signature = 'auctions:start-due';

    protected $description = 'Start approved auctions whose start time has come';

    public function handle(AuctionWorkflow $w): int
    {
        $n = $w->startDue();
        $this->info("started: $n");

        return self::SUCCESS;
    }
}
