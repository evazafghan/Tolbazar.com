<?php

namespace App\Modules\Search\Contracts;

/** Read access to offers as customers see them (used by Cart, later Checkout). */
interface OfferListings
{
    /** @param list<string> $offerUuids @return array<string,OfferListing> keyed by uuid; unknown uuids are absent */
    public function byUuids(array $offerUuids): array;

    /** @param list<int> $offerIds @return array<int,OfferListing> keyed by id */
    public function byIds(array $offerIds): array;
}
