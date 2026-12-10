<?php

namespace App\Modules\Ratings\Console;

use App\Modules\Ratings\Services\Aggregates;
use Illuminate\Console\Command;

final class RecomputeCommand extends Command
{
    protected $signature = 'ratings:recompute';

    protected $description = 'Recompute rating averages, counts and scores of every rated store and driver';

    public function handle(Aggregates $aggregates): int
    {
        $this->info('Recomputed '.$aggregates->recomputeAll().' subjects.');

        return self::SUCCESS;
    }
}
