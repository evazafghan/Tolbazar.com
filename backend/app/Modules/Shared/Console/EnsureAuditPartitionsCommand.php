<?php

namespace App\Modules\Shared\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Creates monthly audit_logs partitions ahead of time. Needs DDL rights, so it runs in the
 * deploy step together with `migrate` (as tolbazar_owner), creating 12 months ahead.
 * Rows that arrive without a partition land in audit_logs_default; a month whose
 * rows already sit in the default partition is skipped and reported.
 */
final class EnsureAuditPartitionsCommand extends Command
{
    protected $signature = 'audit:partitions {--months=12 : How many months ahead, including the current one}';

    protected $description = 'Create upcoming monthly partitions for audit_logs';

    public function handle(): int
    {
        $start = CarbonImmutable::now('UTC')->startOfMonth();
        for ($i = 0; $i < max(1, (int) $this->option('months')); $i++) {
            $from = $start->addMonths($i);
            $to = $from->addMonth();
            $name = 'audit_logs_'.$from->format('Y_m');

            if (DB::selectOne('SELECT to_regclass(?) AS t', [$name])->t !== null) {
                continue;
            }
            $stray = DB::selectOne(
                'SELECT count(*) AS n FROM audit_logs_default WHERE created_at >= ? AND created_at < ?',
                [$from->toIso8601String(), $to->toIso8601String()]
            )->n;
            if ($stray > 0) {
                $this->warn("$name skipped: $stray rows for that month are in audit_logs_default.");

                continue;
            }
            DB::statement(sprintf(
                "CREATE TABLE %s PARTITION OF audit_logs FOR VALUES FROM ('%s') TO ('%s')",
                $name, $from->toIso8601String(), $to->toIso8601String()
            ));
            $this->info("created $name");
        }

        return self::SUCCESS;
    }
}
