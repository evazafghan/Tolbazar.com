<?php

namespace App\Modules\Delivery\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Deletes position history older than delivery.location_retention_days (privacy; DELIVERY_ENGINE.md §2). */
final class PruneLocationsCommand extends Command
{
    protected $signature = 'delivery:prune-locations';

    protected $description = 'Delete driver position history past the retention period';

    public function handle(): int
    {
        $days = max(1, (int) config('tolbazar.delivery.location_retention_days'));
        $total = 0;
        do {
            $n = DB::delete('DELETE FROM driver_locations WHERE ctid IN (
                               SELECT ctid FROM driver_locations WHERE recorded_at < now() - make_interval(days => ?) LIMIT 5000)', [$days]);
            $total += $n;
        } while ($n === 5000);
        $this->info("deleted $total point(s)");

        return self::SUCCESS;
    }
}
