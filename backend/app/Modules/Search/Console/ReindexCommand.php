<?php

namespace App\Modules\Search\Console;

use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Search\Services\OfferIndexer;
use Illuminate\Console\Command;

final class ReindexCommand extends Command
{
    protected $signature = 'search:reindex';

    protected $description = 'Apply search index settings and rebuild the offer index from the database (no downtime)';

    public function handle(SearchEngine $engine, OfferIndexer $indexer): int
    {
        $engine->configure();
        $n = $indexer->rebuild();
        $this->info("Indexed {$n} offer(s) with ".$engine::class.'.');

        return self::SUCCESS;
    }
}
