<?php

namespace App\Modules\Auctions\Console;

use App\Modules\Auctions\Services\TransactionFlow;
use Illuminate\Console\Command;

final class CompleteDueCommand extends Command
{
    protected $signature = 'auctions:complete-due';

    protected $description = 'Complete handed-over auction sales after the confirmation window';

    public function handle(TransactionFlow $f): int
    {
        $n = $f->autoCompleteDue();
        $this->info("completed: $n");

        return self::SUCCESS;
    }
}
