<?php

namespace App\Modules\Stars\Console;

use App\Modules\Stars\Services\Maintenance;
use Illuminate\Console\Command;

final class ReleasePendingCommand extends Command
{
    protected $signature = 'stars:release-pending';

    protected $description = 'Make pending Stars available when their time comes';

    public function handle(Maintenance $m): int
    {
        $this->info((string) json_encode($m->releaseDue()));

        return self::SUCCESS;
    }
}
