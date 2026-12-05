<?php

namespace App\Modules\Shared\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneIdempotencyKeysCommand extends Command
{
    protected $signature = 'idempotency:prune';

    protected $description = 'Delete Idempotency-Key records older than the retention window';

    public function handle(): int
    {
        $n = DB::table('idempotency_keys')
            ->where('created_at', '<', now()->subHours((int) config('tolbazar.idempotency.retention_hours')))->delete();
        $this->info("Deleted {$n} idempotency keys.");

        return self::SUCCESS;
    }
}
