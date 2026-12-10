<?php

namespace App\Modules\Stars\Console;

use App\Modules\Stars\Services\Maintenance;
use Illuminate\Console\Command;

final class ReconcileCommand extends Command
{
    protected $signature = 'stars:reconcile';

    protected $description = 'Check every Stars wallet against the ledger and lots';

    public function handle(Maintenance $m): int
    {
        $this->info((string) json_encode($m->reconcile()));

        return self::SUCCESS;
    }
}
