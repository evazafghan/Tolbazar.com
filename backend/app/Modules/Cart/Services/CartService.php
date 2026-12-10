<?php

namespace App\Modules\Cart\Services;

use App\Modules\Cart\Models\Cart;
use App\Modules\Search\Contracts\OfferListing;
use App\Modules\Search\Contracts\OfferListings;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Multi-vendor cart. Holds quantities only; price, stock and visibility are always read
 * live, so the cart never shows a stale price. Nothing is reserved here: stock is held
 * at checkout (Phase 7).
 */
final class CartService
{
    public const MAX_LINES = 100;

    public const MAX_QTY = 999;

    public function __construct(private readonly OfferListings $offers, private readonly VendorTenancy $tenancy) {}

    /** @return array{0: Cart, 1: string} new guest cart and its secret token (shown once) */
    public function createGuest(): array
    {
        $token = Str::random(48);
        $cart = Cart::query()->create(['token_hash' => hash('sha256', $token)]);

        return [$cart, $token];
    }

    /** The caller's cart: the customer's own (created on first use) or the guest cart of X-Cart-Token. */
    public function resolve(Request $request, bool $create = true): Cart
    {
        if ($user = $request->user()) {
            $id = (int) $user->getAuthIdentifier();

            return $create
                ? Cart::query()->firstOrCreate(['user_id' => $id])
                : (Cart::query()->where('user_id', $id)->first() ?? new Cart(['user_id' => $id]));
        }

        return $this->guest((string) $request->header('X-Cart-Token'))
            ?? throw ProblemException::make(404, 'CART_NOT_FOUND');
    }

    public function guest(string $token): ?Cart
    {
        return strlen($token) >= 32 && strlen($token) <= 128
            ? Cart::query()->whereNull('user_id')->where('token_hash', hash('sha256', $token))->first()
            : null;
    }

    /** Sets the quantity of an offer (0 removes it). Only offers customers can see and buy are accepted. */
    public function setQty(Cart $cart, string $offerUuid, int $qty): void
    {
        DB::transaction(function () use ($cart, $offerUuid, $qty) {
            Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
            $offer = $this->offers->byUuids([$offerUuid])[$offerUuid] ?? null;
            if ($qty === 0) {
                if ($offer) {
                    DB::table('cart_items')->where('cart_id', $cart->id)->where('store_product_id', $offer->offerId)->delete();
                }
                $cart->touch();

                return;
            }
            if ($offer === null || ! $offer->visible) {
                throw ProblemException::make(409, 'OFFER_UNAVAILABLE');
            }
            if ($offer->enquiryOnly) {
                throw ProblemException::make(409, 'OFFER_ENQUIRY_ONLY');
            }
            $this->assertQty($offer, $qty);
            $exists = DB::table('cart_items')->where('cart_id', $cart->id)->where('store_product_id', $offer->offerId)->exists();
            if (! $exists && DB::table('cart_items')->where('cart_id', $cart->id)->count() >= self::MAX_LINES) {
                throw ProblemException::make(422, 'CART_FULL', ['max_lines' => self::MAX_LINES]);
            }
            DB::table('cart_items')->upsert(
                [['cart_id' => $cart->id, 'store_product_id' => $offer->offerId, 'qty' => $qty, 'created_at' => now(), 'updated_at' => now()]],
                ['cart_id', 'store_product_id'], ['qty', 'updated_at'],
            );
            $cart->touch();
        });
    }

    public function clear(Cart $cart): void
    {
        if ($cart->exists) {
            DB::table('cart_items')->where('cart_id', $cart->id)->delete();
            $cart->touch();
        }
    }

    /**
     * Moves a guest cart into the customer's cart after sign-in. Quantities add up, capped by
     * what can be bought; unavailable offers are dropped. The guest cart is deleted.
     *
     * @return int lines merged
     */
    public function merge(Cart $into, Cart $guest): int
    {
        return DB::transaction(function () use ($into, $guest) {
            Cart::query()->whereKey([$into->id, $guest->id])->orderBy('id')->lockForUpdate()->get();
            $guestItems = DB::table('cart_items')->where('cart_id', $guest->id)->pluck('qty', 'store_product_id')->all();
            $mine = DB::table('cart_items')->where('cart_id', $into->id)->pluck('qty', 'store_product_id')->all();
            $offers = $this->offers->byIds(array_keys($guestItems));
            $merged = 0;
            foreach ($guestItems as $offerId => $qty) {
                $o = $offers[$offerId] ?? null;
                if ($o === null || ! $o->visible || $o->enquiryOnly) {
                    continue;
                }
                $cap = min(self::MAX_QTY, $o->maxPerOrder ?? self::MAX_QTY, $o->available ?? self::MAX_QTY);
                $new = min(($mine[$offerId] ?? 0) + $qty, $cap);
                if ($new < 1 || (! isset($mine[$offerId]) && count($mine) >= self::MAX_LINES)) {
                    continue;
                }
                DB::table('cart_items')->upsert(
                    [['cart_id' => $into->id, 'store_product_id' => $offerId, 'qty' => $new, 'created_at' => now(), 'updated_at' => now()]],
                    ['cart_id', 'store_product_id'], ['qty', 'updated_at'],
                );
                $mine[$offerId] = $new;
                $merged++;
            }
            $guest->delete();
            $into->touch();

            return $merged;
        });
    }

    /** The cart grouped by store (one future vendor order per store), with live prices and issues. */
    public function present(Cart $cart): array
    {
        $items = $cart->exists
            ? DB::table('cart_items')->where('cart_id', $cart->id)->orderBy('created_at')->orderBy('store_product_id')->get()
            : collect();
        $offers = $this->offers->byIds($items->pluck('store_product_id')->map(fn ($v) => (int) $v)->all());
        $stores = $this->tenancy->storesByIds(array_values(array_unique(array_map(fn (OfferListing $o) => $o->storeId, $offers))));

        $groups = [];
        $currency = $cart->currency ?? 'AFN';
        foreach ($items as $it) {
            $o = $offers[$it->store_product_id] ?? null;
            if ($o === null) {
                continue; // offer removed entirely
            }
            $issues = [];
            if (! $o->visible) {
                $issues[] = ['code' => 'UNAVAILABLE'];
            } else {
                if ($o->available !== null && $o->available < $it->qty) {
                    $issues[] = ['code' => 'INSUFFICIENT_STOCK', 'available' => $o->available];
                }
                if ($o->maxPerOrder !== null && $it->qty > $o->maxPerOrder) {
                    $issues[] = ['code' => 'QUANTITY_LIMIT', 'max_per_order' => $o->maxPerOrder];
                }
            }
            $line = $o->visible ? $o->priceAmount * $it->qty : 0;
            $g = &$groups[$o->storeId];
            $g ??= ['store_id' => $o->storeId, 'items' => [], 'subtotal' => 0];
            $g['items'][] = [
                'offer_uuid' => $o->offerUuid,
                'qty' => (int) $it->qty,
                'listing' => $o->listing,
                'unit_price' => $o->visible ? MoneyPresenter::present($o->priceAmount, $o->currency) : null,
                'line_total' => $o->visible ? MoneyPresenter::present($line, $o->currency) : null,
                'issues' => $issues,
            ];
            $g['subtotal'] += $line;
            unset($g);
        }

        $total = 0;
        $count = 0;
        $out = [];
        foreach ($groups as $g) {
            $s = $stores[$g['store_id']] ?? null;
            $total += $g['subtotal'];
            $count += array_sum(array_map(fn ($i) => $i['listing'] ? $i['qty'] : 0, $g['items']));
            $min = $s?->minOrderAmount ?? 0;
            $out[] = [
                'store' => $s ? ['uuid' => $s->uuid, 'slug' => $s->slug, 'name' => Translations::resolve($s->name)] : null,
                'items' => $g['items'],
                'subtotal' => MoneyPresenter::present($g['subtotal'], $currency),
                'min_order' => MoneyPresenter::present($min, $currency),
                'meets_min_order' => $g['subtotal'] >= $min,
            ];
        }

        return [
            'uuid' => $cart->exists ? $cart->uuid : null,
            'groups' => $out,
            'item_count' => $count,
            'subtotal' => MoneyPresenter::present($total, $currency),
            'has_issues' => collect($out)->flatMap(fn ($g) => $g['items'])->contains(fn ($i) => $i['issues'] !== []),
        ];
    }

    private function assertQty(OfferListing $o, int $qty): void
    {
        if ($o->maxPerOrder !== null && $qty > $o->maxPerOrder) {
            throw ProblemException::make(409, 'QUANTITY_LIMIT', ['max_per_order' => $o->maxPerOrder]);
        }
        if ($o->available !== null && $qty > $o->available) {
            throw ProblemException::make(409, 'INSUFFICIENT_STOCK', ['available' => $o->available]);
        }
    }
}
