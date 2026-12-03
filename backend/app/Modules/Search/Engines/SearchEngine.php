<?php

namespace App\Modules\Search\Engines;

/**
 * Index of visible offers. Documents come from OfferDocuments; engines only store and
 * query them. Hits are offer uuids, one per (store, product) listing.
 */
interface SearchEngine
{
    /** @param list<array<string,mixed>> $documents */
    public function upsert(array $documents): void;

    /** @param list<string> $offerUuids */
    public function delete(array $offerUuids): void;

    public function search(SearchQuery $query): SearchResult;

    /** Rebuilds the whole index from $chunks (iterable of document lists) without a blank window. */
    public function rebuild(iterable $chunks): int;

    /** Creates the index / applies settings. */
    public function configure(): void;
}
