<?php

namespace App\Modules\Orders\Console;

use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Orders\Services\OrderTransitions;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Console\Command;

final class CompleteDueOrdersCommand extends Command
{
    protected $signature = 'orders:complete-due';

    protected $description = 'Complete delivered / picked-up vendor orders whose return window has passed';

    public function handle(OrderTransitions $transitions): int
    {
        $n = 0;
        VendorOrder::query()->whereIn('status', ['delivered', 'picked_up'])
            ->where('handed_over_at', '<=', now()->subHours((int) config('tolbazar.orders.return_window_hours')))
            ->orderBy('id')->chunkById(100, function ($rows) use ($transitions, &$n) {
                foreach ($rows as $vo) {
                    try {
                        $transitions->complete($vo);
                        $n++;
                    } catch (ProblemException) {
                        // a return was requested meanwhile
                    }
                }
            });
        $this->info("Completed {$n} vendor orders.");

        return self::SUCCESS;
    }
}
