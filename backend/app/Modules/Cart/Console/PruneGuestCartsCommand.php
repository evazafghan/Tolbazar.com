<?php

namespace App\Modules\Cart\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneGuestCartsCommand extends Command
{
    protected $signature = 'cart:prune-guests {--days=30}';

    protected $description = 'Delete guest carts not used for the given number of days';

    public function handle(): int
    {
        $n = DB::table('carts')->whereNull('user_id')->where('updated_at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->info("Deleted {$n} guest cart(s).");

        return self::SUCCESS;
    }
}
