<?php

namespace App\Modules\Search\Console;

use App\Modules\Inventory\Contracts\OfferPricing;
use App\Modules\Search\Services\OfferIndexer;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** Discounts start and end on their own; re-index the businesses whose discounts crossed a boundary. */
final class RefreshDiscountsCommand extends Command
{
    protected $signature = 'search:refresh-discounts';

    protected $description = 'Re-index offers whose discounts started or ended since the last run';

    public function handle(OfferPricing $pricing, OfferIndexer $indexer): int
    {
        $now = now();
        $from = Carbon::parse(Cache::get('search:discounts_checked_at', $now->copy()->subHour()->toIso8601String()));
        foreach ($pricing->businessesWithDiscountBoundaries($from, $now) as $businessId) {
            $indexer->syncWhere('business_id', $businessId);
        }
        Cache::forever('search:discounts_checked_at', $now->toIso8601String());

        return self::SUCCESS;
    }
}
