<?php

namespace App\Modules\Stars\Console;

use App\Modules\Stars\Services\Maintenance;
use Illuminate\Console\Command;

final class ExpireCommand extends Command
{
    protected $signature = 'stars:expire';

    protected $description = 'Expire Star lots and coupons past their expiry';

    public function handle(Maintenance $m): int
    {
        $this->info((string) json_encode($m->expireDue()));

        return self::SUCCESS;
    }
}
