<?php

namespace App\Modules\Search\Services;

use App\Modules\Inventory\Contracts\OfferPricing;
use App\Modules\Search\Contracts\OfferListing;
use App\Modules\Search\Contracts\OfferListings;
use App\Modules\Shared\Media\ImageProcessor;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Shared\Support\Translations;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns offer uuids into customer-facing listings, always from live data (the index may
 * lag by up to a minute; anything no longer visible is dropped here).
 */
final class ListingPresenter implements OfferListings
{
    public function __construct(private readonly OfferPricing $pricing, private readonly VerticalDetails $verticals) {}

    /** @param list<string> $offerUuids @return list<array<string,mixed>> */
    public function listings(array $offerUuids): array
    {
        if ($offerUuids === []) {
            return [];
        }
        $rows = DB::table('search_offers')->whereIn('offer_uuid', $offerUuids)->where('is_visible', true)->get()->keyBy('offer_uuid');
        $quotes = $this->pricing->quote($rows->pluck('offer_id')->map(fn ($id) => (int) $id)->all());
        $out = [];
        foreach ($offerUuids as $uuid) {
            if (isset($rows[$uuid])) {
                $out[] = $this->present($rows[$uuid], $quotes[$rows[$uuid]->offer_id] ?? null);
            }
        }

        return $out;
    }

    public function byUuids(array $offerUuids): array
    {
        $uuids = array_values(array_filter($offerUuids, fn ($u) => is_string($u) && Str::isUuid($u)));

        return $uuids === [] ? [] : $this->snapshots(DB::table('search_offers')->whereIn('offer_uuid', $uuids)->get()->all(), 'offer_uuid');
    }

    public function byIds(array $offerIds): array
    {
        return $offerIds === [] ? [] : $this->snapshots(DB::table('search_offers')->whereIn('offer_id', $offerIds)->get()->all(), 'offer_id');
    }

    /** @param list<object> $rows */
    private function snapshots(array $rows, string $key): array
    {
        $quotes = $this->pricing->quote(array_map(fn ($r) => (int) $r->offer_id, $rows));
        $out = [];
        foreach ($rows as $r) {
            $q = $quotes[$r->offer_id] ?? null;
            $out[$r->{$key}] = new OfferListing(
                (int) $r->offer_id, $r->offer_uuid, (int) $r->store_id, (bool) $r->is_visible,
                $r->track_stock ? max(0, $r->on_hand - $r->reserved) : null,
                $r->max_per_order !== null ? (int) $r->max_per_order : null,
                $q?->amount ?? (int) $r->price_amount, $r->currency,
                $r->is_visible ? $this->present($r, $q) : null,
                businessId: (int) $r->business_id,
                productId: (int) $r->product_id,
                variantId: (int) $r->variant_id,
                baseAmount: $q?->baseAmount ?? (int) $r->price_amount,
                discountUuid: $q?->discountUuid,
                productName: json_decode($r->product_name, true) ?: [],
                variantAttributes: json_decode($r->variant_attributes, true) ?: [],
                productUuid: $r->product_uuid,
                variantUuid: $r->variant_uuid,
                enquiryOnly: $this->verticals->enquiryOnly($r->category_vertical ?? null),
            );
        }

        return $out;
    }

    /** @return list<array<string,mixed>> all visible offers of a product, cheapest first */
    public function offersForProduct(int $productId): array
    {
        $rows = DB::table('search_offers')->where('product_id', $productId)->where('is_visible', true)->orderBy('offer_id')->get();
        $quotes = $this->pricing->quote($rows->pluck('offer_id')->map(fn ($id) => (int) $id)->all());
        $out = array_map(fn ($r) => $this->present($r, $quotes[$r->offer_id] ?? null), $rows->all());
        usort($out, fn ($a, $b) => [! $a['in_stock'], $a['price']['current']['amount']] <=> [! $b['in_stock'], $b['price']['current']['amount']]);

        return $out;
    }

    private function present(object $r, $quote): array
    {
        $current = $quote?->amount ?? (int) $r->price_amount;
        $compare = $quote?->compareAtAmount ?? ($r->compare_at_amount !== null ? (int) $r->compare_at_amount : null);
        $available = $r->track_stock ? max(0, $r->on_hand - $r->reserved) : null;

        return [
            'offer_uuid' => $r->offer_uuid,
            'product' => [
                'uuid' => $r->product_uuid,
                'slug' => $r->product_slug,
                'name' => Translations::resolve(json_decode($r->product_name, true)),
                'brand' => $r->brand,
                'condition' => $r->condition,
                'image' => $r->image_variants ? ImageProcessor::urls($r->image_disk, json_decode($r->image_variants, true)) : null,
            ],
            'variant' => ['uuid' => $r->variant_uuid, 'attributes' => (object) (json_decode($r->variant_attributes, true) ?: [])],
            'store' => ['uuid' => $r->store_uuid, 'slug' => $r->store_slug, 'name' => Translations::resolve(json_decode($r->store_name, true)), 'province_code' => $r->province_code],
            'price' => [
                'current' => MoneyPresenter::present($current, $r->currency),
                'compare_at' => $compare !== null && $compare > $current ? MoneyPresenter::present($compare, $r->currency) : null,
                'discount_ends_at' => $quote?->discountEndsAt,
            ],
            'in_stock' => (bool) $r->in_stock,
            // Exact counts are not exposed; only a "few left" hint.
            'low_stock' => $available !== null && $available > 0 && $available <= (int) config('tolbazar.search.low_stock_hint', 5),
            'max_per_order' => $r->max_per_order !== null ? (int) $r->max_per_order : null,
        ];
    }
}
