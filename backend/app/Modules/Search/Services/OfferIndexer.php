<?php

namespace App\Modules\Search\Services;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Inventory\Contracts\OfferPricing;
use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Search\Engines\VerticalConditions;
use Generator;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the search index in step with the `search_offers` projection. Every sync reads
 * current state, so replaying an event is harmless (idempotent by construction).
 */
final class OfferIndexer
{
    public function __construct(
        private readonly SearchEngine $engine,
        private readonly OfferPricing $pricing,
        private readonly ProductCatalog $catalog,
    ) {}

    /** @param 'offer_id'|'product_id'|'store_id'|'business_id' $column */
    public function syncWhere(string $column, int $value): void
    {
        $ids = DB::table('search_offers')->where($column, $value)->pluck('offer_id')->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            $this->sync($chunk);
        }
    }

    /** @param list<int> $offerIds */
    public function sync(array $offerIds): void
    {
        $rows = DB::table('search_offers')->whereIn('offer_id', $offerIds)->get();
        $visible = $rows->where('is_visible', true)->values()->all();
        $hidden = $rows->where('is_visible', false)->pluck('offer_uuid')->all();
        $this->engine->upsert($this->documents($visible));
        $this->engine->delete($hidden);
    }

    public function rebuild(): int
    {
        return $this->engine->rebuild($this->allVisible());
    }

    /** @return Generator<list<array<string,mixed>>> */
    private function allVisible(): Generator
    {
        $lastId = 0;
        while (true) {
            $rows = DB::table('search_offers')->where('is_visible', true)->where('offer_id', '>', $lastId)
                ->orderBy('offer_id')->limit(500)->get()->all();
            if ($rows === []) {
                return;
            }
            $lastId = end($rows)->offer_id;
            yield $this->documents($rows);
        }
    }

    /** @param list<object> $rows @return list<array<string,mixed>> */
    public function documents(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $quotes = $this->pricing->quote(array_map(fn ($r) => (int) $r->offer_id, $rows));
        $paths = [];
        $names = [];
        $docs = [];
        foreach ($rows as $r) {
            $name = json_decode($r->product_name, true) ?: [];
            $paths[$r->category_id] ??= $this->catalog->categoryPath((int) $r->category_id);
            $names[$r->category_id] ??= $this->catalog->categoryNames((int) $r->category_id);
            $inStock = (bool) $r->in_stock;
            $docs[] = [
                'id' => $r->offer_uuid,
                'listing_key' => $r->store_id.'-'.$r->product_id,
                'product_uuid' => $r->product_uuid,
                'name_ps' => $name['ps'] ?? '',
                'name_fa' => $name['fa'] ?? '',
                'name_en' => $name['en'] ?? '',
                'brand' => $r->brand,
                'category_ids' => $paths[$r->category_id],
                'category_names' => $names[$r->category_id],
                'province' => $r->province_code,
                'store_uuid' => $r->store_uuid,
                'condition' => $r->condition,
                'price' => $quotes[$r->offer_id]->amount ?? (int) $r->price_amount,
                'in_stock' => $inStock,
                'in_stock_rank' => $inStock ? 1 : 0,
                'approved_ts' => $r->approved_at ? strtotime($r->approved_at) : 0,
            ] + VerticalConditions::document($r);
        }

        return $docs;
    }
}
