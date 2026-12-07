<?php

namespace App\Modules\Delivery\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Monthly partitions for driver_locations, created ahead. Needs DDL rights, so it runs in the
 * deploy step with `migrate` (as tolbazar_owner), like audit:partitions. Rows without a
 * partition land in driver_locations_default.
 */
final class EnsureLocationPartitionsCommand extends Command
{
    protected $signature = 'delivery:ensure-partitions {--months=3 : How many months ahead, including the current one}';

    protected $description = 'Create upcoming monthly partitions for driver_locations';

    public function handle(): int
    {
        $start = CarbonImmutable::now('UTC')->startOfMonth();
        for ($i = 0; $i < max(1, (int) $this->option('months')); $i++) {
            $from = $start->addMonths($i);
            $to = $from->addMonth();
            $name = 'driver_locations_'.$from->format('Y_m');
            if (DB::selectOne('SELECT to_regclass(?) AS t', [$name])->t !== null) {
                continue;
            }
            $stray = DB::selectOne('SELECT count(*) AS n FROM driver_locations_default WHERE recorded_at >= ? AND recorded_at < ?',
                [$from->toIso8601String(), $to->toIso8601String()])->n;
            if ($stray > 0) {
                $this->warn("$name skipped: $stray rows for that month are in driver_locations_default.");

                continue;
            }
            DB::statement(sprintf("CREATE TABLE %s PARTITION OF driver_locations FOR VALUES FROM ('%s') TO ('%s')",
                $name, $from->toIso8601String(), $to->toIso8601String()));
            $this->info("created $name");
        }

        return self::SUCCESS;
    }
}
