<?php

namespace App\Modules\Orders\Services;

use App\Modules\Identity\Contracts\AddressSnapshot;
use App\Modules\Search\Contracts\OfferListings;
use App\Modules\Shared\Support\MoneyPresenter as M;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Contracts\FulfillmentOption;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use App\Modules\Vendor\Contracts\VendorTenancy;

/**
 * Computes a checkout quote from cart lines: live prices (with vendor discounts), stock,
 * per-store fulfilment options and fees, minimum orders and totals. Pure: it reads, it
 * never writes. Placing an order runs it again and compares.
 *
 * Cash on delivery only. A Stars coupon is applied afterwards (Quote::withCoupon, Phase 11).
 */
final class QuoteBuilder
{
    public const PAYMENT_METHODS = ['cod'];

    public function __construct(
        private readonly OfferListings $offers,
        private readonly VendorTenancy $tenancy,
        private readonly FulfillmentQuotes $fulfillment,
    ) {}

    /**
     * @param  list<array{offer_id:int,qty:int}>  $lines
     * @param  array<string,string>  $choices  store uuid => fulfilment method
     */
    public function build(array $lines, ?AddressSnapshot $address, array $choices): Quote
    {
        $offers = $this->offers->byIds(array_values(array_unique(array_column($lines, 'offer_id'))));
        $byStore = [];
        foreach ($lines as $l) {
            $o = $offers[$l['offer_id']] ?? null;
            $issue = match (true) {
                // Enquiry-only listings (real estate, vehicles) are never ordered, even if already in a cart.
                $o === null || ! $o->visible || $o->enquiryOnly => 'UNAVAILABLE',
                $o->maxPerOrder !== null && $l['qty'] > $o->maxPerOrder => 'QUANTITY_LIMIT',
                $o->available !== null && $l['qty'] > $o->available => 'INSUFFICIENT_STOCK',
                default => null,
            };
            if ($o === null) {
                continue; // offer no longer exists; nothing to show or order
            }
            $byStore[$o->storeId][] = ['offer' => $o, 'qty' => $l['qty'], 'issue' => $issue];
        }

        $stores = $this->tenancy->storesByIds(array_keys($byStore));
        $subtotals = [];
        foreach ($byStore as $storeId => $rows) {
            $subtotals[$storeId] = array_sum(array_map(fn ($r) => $r['issue'] ? 0 : $r['offer']->priceAmount * $r['qty'], $rows));
        }
        $options = $this->fulfillment->forStores(array_keys($byStore), $address?->lat, $address?->lng, $subtotals);

        $groups = [];
        $issues = [];
        foreach ($byStore as $storeId => $rows) {
            $store = $stores[$storeId] ?? null;
            $f = $options[$storeId] ?? null;
            if ($store === null || $f === null) {
                continue;
            }
            $groupIssues = [];
            $items = [];
            foreach ($rows as $r) {
                $o = $r['offer'];
                if ($r['issue']) {
                    $groupIssues[] = 'ITEM_'.$r['issue'];
                }
                if ($o->currency !== $store->currency) {
                    $groupIssues[] = 'CURRENCY_MISMATCH';
                }
                $items[] = [
                    'offer_id' => $o->offerId, 'offer_uuid' => $o->offerUuid, 'qty' => $r['qty'], 'issue' => $r['issue'],
                    'unit_price' => $o->baseAmount, 'unit_discount' => $o->unitDiscount(), 'price' => $o->priceAmount,
                    'line_total' => $o->priceAmount * $r['qty'], 'currency' => $o->currency,
                    'product_uuid' => $o->productUuid, 'variant_uuid' => $o->variantUuid,
                    'name' => $o->productName, 'variant' => $o->variantAttributes,
                    'image' => $o->listing['product']['image'] ?? null,
                ];
            }
            if (! $f->acceptingOrders) {
                $groupIssues[] = 'STORE_UNAVAILABLE';
            }
            $method = $choices[$store->uuid] ?? $f->defaultMethod();
            $chosen = $method !== null ? $f->option($method) : null;
            if ($method === null) {
                $groupIssues[] = 'NO_FULFILLMENT_METHOD';
            } elseif ($chosen === null || ! $chosen->available) {
                $groupIssues[] = 'METHOD_UNAVAILABLE';
            } elseif ($chosen->currency !== null && $chosen->currency !== $store->currency) {
                $groupIssues[] = 'CURRENCY_MISMATCH';
            }
            $subtotal = $subtotals[$storeId];
            if ($subtotal < $store->minOrderAmount) {
                $groupIssues[] = 'BELOW_MIN_ORDER';
            }
            $fee = ($chosen?->available ? $chosen->feeAmount : 0) ?? 0;
            $groups[] = [
                'store_id' => $storeId, 'business_id' => $store->businessId, 'store' => $store,
                'method' => $method, 'fee' => $fee, 'eta' => $chosen?->available ? [$chosen->etaMinMinutes, $chosen->etaMaxMinutes] : null,
                'options' => $f->options, 'pickup' => $f, 'items' => $items, 'subtotal' => $subtotal,
                'total' => $subtotal + $fee, 'currency' => $store->currency, 'issues' => array_values(array_unique($groupIssues)),
            ];
            array_push($issues, ...$groupIssues);
        }
        if ($groups === []) {
            $issues[] = 'CART_EMPTY';
        }
        $currencies = array_unique(array_column($groups, 'currency'));
        if (count($currencies) > 1) {
            $issues[] = 'CURRENCY_MISMATCH';
        }

        return new Quote($groups, $address, array_values(array_unique($issues)), $currencies[0] ?? 'AFN');
    }

    /** Customer-facing JSON for a quote. */
    public static function present(Quote $q): array
    {
        $c = $q->currency;

        return [
            'placeable' => $q->placeable(),
            'currency' => $c,
            'issues' => $q->issues,
            'address' => $q->address ? ['uuid' => $q->address->uuid, 'label' => $q->address->label, 'landmark' => $q->address->landmark] : null,
            'groups' => array_map(fn ($g) => [
                'store' => ['name' => Translations::resolve($g['store']->name)] + $g['store']->toRef(),
                'fulfillment' => [
                    'method' => $g['method'],
                    'fee' => M::present($g['fee'], $c),
                    'eta_minutes' => $g['eta'] ? ['min' => $g['eta'][0], 'max' => $g['eta'][1]] : null,
                    'options' => array_map(fn (FulfillmentOption $o) => [
                        'method' => $o->method, 'available' => $o->available, 'reason' => $o->reason,
                        'fee' => M::present($o->feeAmount, $o->currency ?? $c),
                        'eta_minutes' => $o->available ? ['min' => $o->etaMinMinutes, 'max' => $o->etaMaxMinutes] : null,
                        'distance_km' => $o->distanceKm,
                    ], array_values($g['options'])),
                    'pickup' => $g['method'] === FulfillmentOption::PICKUP ? [
                        'address' => $g['pickup']->addressText,
                        'instructions' => Translations::resolve($g['pickup']->pickupInstructions),
                    ] : null,
                ],
                'items' => array_map(fn ($i) => [
                    'offer_uuid' => $i['offer_uuid'], 'product_uuid' => $i['product_uuid'],
                    'name' => Translations::resolve($i['name']), 'variant' => (object) $i['variant'], 'image' => $i['image'],
                    'qty' => $i['qty'], 'unit_price' => M::present($i['unit_price'], $c), 'unit_discount' => M::present($i['unit_discount'], $c),
                    'line_total' => M::present($i['line_total'], $c), 'issue' => $i['issue'],
                ], $g['items']),
                'min_order' => M::present($g['store']->minOrderAmount, $c),
                'subtotal' => M::present($g['subtotal'], $c),
                'delivery_fee' => M::present($g['fee'], $c),
                'stars_discount' => M::present($g['stars_discount'] ?? 0, $c),
                'total' => M::present($g['total'], $c),
                'issues' => $g['issues'],
            ], $q->groups),
            'totals' => [
                'subtotal' => M::present($q->subtotal(), $c),
                'delivery_fee' => M::present($q->deliveryFee(), $c),
                'discount' => M::present(0, $c),
                'stars_discount' => M::present($q->starsDiscount(), $c),
                'total' => M::present($q->total(), $c),
                'vendor_savings' => M::present($q->vendorSavings(), $c),
            ],
            'payment_methods' => self::PAYMENT_METHODS,
            // The applied Stars coupon (or why it cannot be used); null without one.
            'coupon' => $q->coupon ? [
                'uuid' => $q->coupon->couponUuid, 'code' => $q->coupon->code !== '' ? $q->coupon->code : null,
                'name' => $q->coupon->name ? Translations::resolve($q->coupon->name) : null,
                'discount' => M::present($q->starsDiscount(), $c), 'issue' => $q->coupon->issue,
            ] : null,
        ];
    }
}
