<?php

namespace App\Modules\Inventory\Console;

use App\Modules\Inventory\Contracts\StockLedger;
use Illuminate\Console\Command;

final class ExpireReservationsCommand extends Command
{
    protected $signature = 'inventory:expire-reservations';

    protected $description = 'Release stock held by reservations that have passed their expiry time';

    public function handle(StockLedger $ledger): int
    {
        $n = $ledger->expireDue();
        $this->info("Expired {$n} reservation(s).");

        return self::SUCCESS;
    }
}
