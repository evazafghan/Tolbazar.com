<?php

namespace App\Modules\Auctions\Console;

use App\Modules\Auctions\Services\AuctionCloser;
use Illuminate\Console\Command;

final class CloseDueCommand extends Command
{
    protected $signature = 'auctions:close-due';

    protected $description = 'Close live auctions whose end time has passed';

    public function handle(AuctionCloser $c): int
    {
        $r = $c->closeDue();
        $this->info("won: {$r['won']}, unsold: {$r['unsold']}");

        return self::SUCCESS;
    }
}
