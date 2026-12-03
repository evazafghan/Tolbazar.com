<?php

namespace App\Modules\Search\Engines;

final readonly class SearchResult
{
    /** @param list<string> $offerUuids ordered hits (one per store+product listing) */
    public function __construct(public array $offerUuids, public int $total) {}
}
