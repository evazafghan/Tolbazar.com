<?php

namespace App\Modules\Orders\Console;

use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Orders\Services\OrderTransitions;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Console\Command;

final class ExpireUnacceptedOrdersCommand extends Command
{
    protected $signature = 'orders:expire-unaccepted';

    protected $description = 'Cancel vendor orders the store did not accept in time and release their stock';

    public function handle(OrderTransitions $transitions): int
    {
        $n = 0;
        VendorOrder::query()->where('status', 'placed')->where('accept_by', '<=', now())->orderBy('id')
            ->chunkById(100, function ($rows) use ($transitions, &$n) {
                foreach ($rows as $vo) {
                    try {
                        $transitions->timeout($vo);
                        $n++;
                    } catch (ProblemException) {
                        // accepted or cancelled meanwhile
                    }
                }
            });
        $this->info("Cancelled {$n} unaccepted vendor orders.");

        return self::SUCCESS;
    }
}
