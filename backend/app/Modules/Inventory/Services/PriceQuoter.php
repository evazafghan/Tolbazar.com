<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Inventory\Contracts\OfferPricing;
use App\Modules\Inventory\Contracts\PriceQuote;
use App\Modules\Inventory\Models\Discount;
use App\Modules\Inventory\Models\StoreProduct;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Applies vendor discounts. Discounts never stack: the one giving the largest reduction
 * wins (ties: the most specific scope, then the oldest). Percent reductions are rounded
 * down to the minor unit; a price never goes below zero.
 */
final class PriceQuoter implements OfferPricing
{
    private const SPECIFICITY = ['variant' => 5, 'product' => 4, 'category' => 3, 'store' => 2, 'business' => 1];

    public function __construct(private readonly ProductCatalog $catalog) {}

    public function quote(array $offerIds, ?DateTimeInterface $at = null): array
    {
        if ($offerIds === []) {
            return [];
        }
        $at ??= now();
        $offers = StoreProduct::query()->whereIn('id', $offerIds)->get();
        $discounts = Discount::query()->whereIn('business_id', $offers->pluck('business_id')->unique())
            ->where('is_active', true)->where('starts_at', '<=', $at)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('uses_count', '<', 'max_uses'))
            ->orderBy('id')->get()->groupBy('business_id');
        $variants = $discounts->isEmpty() ? [] : $this->catalog->variants($offers->pluck('variant_id')->all());

        $out = [];
        foreach ($offers as $o) {
            $best = null;
            $bestCut = 0;
            foreach ($discounts[$o->business_id] ?? [] as $d) {
                if (! $this->applies($d, $o, $variants)) {
                    continue;
                }
                $cut = $this->reduction($d, $o);
                if ($cut > $bestCut || ($cut === $bestCut && $cut > 0 && self::SPECIFICITY[$d->scope] > self::SPECIFICITY[$best->scope])) {
                    $best = $d;
                    $bestCut = $cut;
                }
            }
            $out[$o->id] = new PriceQuote(
                $o->price_amount, $o->price_amount - $bestCut, $o->currency,
                $best ? $o->price_amount : $o->compare_at_amount,
                $best?->uuid, $best?->ends_at?->toIso8601ZuluString(),
            );
        }

        return $out;
    }

    public function businessesWithDiscountBoundaries(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return DB::table('discounts')
            ->where(fn ($q) => $q->whereBetween('starts_at', [$from, $to])->orWhereBetween('ends_at', [$from, $to]))
            ->distinct()->pluck('business_id')->map(fn ($id) => (int) $id)->all();
    }

    private function applies(Discount $d, StoreProduct $o, array $variants): bool
    {
        return match ($d->scope) {
            'business' => true,
            'store' => $d->scope_id === $o->store_id,
            'product' => $d->scope_id === $o->product_id,
            'variant' => $d->scope_id === $o->variant_id,
            'category' => isset($variants[$o->variant_id])
                && in_array($d->scope_id, $this->catalog->categoryPath($variants[$o->variant_id]->categoryId), true),
        };
    }

    private function reduction(Discount $d, StoreProduct $o): int
    {
        if ($d->type === 'fixed') {
            return $d->currency === $o->currency ? min($d->value, $o->price_amount) : 0;
        }
        $cut = Money::ofMinor($o->price_amount, $o->currency)
            ->multipliedBy($d->value)->dividedBy(10000, RoundingMode::Down);

        return min((int) (string) $cut->getMinorAmount(), $o->price_amount);
    }
}
