<?php

namespace App\Modules\Orders\Services;

use App\Modules\Cart\Contracts\CartLines;
use App\Modules\Finance\Contracts\CommissionRates;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Orders\Models\CheckoutSession;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Stars\Contracts\StarCoupons;
use App\Modules\Vendor\Contracts\FulfillmentOption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Places an order from a checkout quote in one database transaction
 * (SYSTEM_ARCHITECTURE.md §9.1): re-price and compare with the quote, reserve stock
 * (rows locked in id order), write the parent order, one vendor order per store, items with
 * price snapshots, the address snapshot, status history and outbox events.
 */
final class OrderPlacer
{
    public function __construct(
        private readonly QuoteBuilder $builder,
        private readonly CheckoutService $checkout,
        private readonly StockLedger $stock,
        private readonly CartLines $cart,
        private readonly UserDirectory $users,
        private readonly CommissionRates $commission,
        private readonly StarCoupons $coupons,
    ) {}

    public function place(int $userId, string $quoteUuid, string $paymentMethod, ?string $note, string $idempotencyKey): Order
    {
        if (! in_array($paymentMethod, QuoteBuilder::PAYMENT_METHODS, true)) {
            throw ProblemException::make(422, 'PAYMENT_METHOD_UNAVAILABLE', ['available' => QuoteBuilder::PAYMENT_METHODS]);
        }

        return DB::transaction(function () use ($userId, $quoteUuid, $paymentMethod, $note, $idempotencyKey) {
            $session = CheckoutSession::query()->where('user_id', $userId)
                ->where('uuid', Str::isUuid($quoteUuid) ? $quoteUuid : null)->lockForUpdate()->first()
                ?? throw ProblemException::make(404, 'QUOTE_NOT_FOUND');
            if ($session->status === 'placed') {
                throw ProblemException::make(409, 'QUOTE_ALREADY_PLACED');
            }
            if ($session->status === 'expired' || $session->expires_at->isPast()) {
                throw ProblemException::make(409, 'QUOTE_EXPIRED');
            }
            if (! $session->placeable) {
                throw ProblemException::make(409, 'QUOTE_NOT_PLACEABLE');
            }

            $address = $this->checkout->address($userId, $session->address_uuid);
            $quote = $this->checkout->withCoupon($this->builder->build($session->lines, $address, $session->fulfillment), $userId, $session->coupon_uuid);
            if ($quote->hasStockIssue()) {
                throw ProblemException::make(409, 'STOCK_CHANGED');
            }
            if (! $quote->placeable()) {
                throw ProblemException::make(409, 'QUOTE_NOT_PLACEABLE', ['issues' => $quote->issues]);
            }
            if (Quote::canonical($quote->fingerprint()) !== Quote::canonical($session->quote)) {
                throw ProblemException::make(409, 'PRICE_CHANGED');
            }

            $orderUuid = (string) Str::uuid7();
            $coupon = null;
            if ($session->coupon_uuid !== null) {
                // Locks the coupon: two orders can never use it (STARS_ENGINE.md §5).
                $coupon = $this->coupons->use($userId, $session->coupon_uuid, $quote->subtotal(), $quote->currency, $orderUuid);
                if ($coupon->issue !== null) {
                    throw ProblemException::make(409, $coupon->issue);
                }
            }
            $lines = [];
            foreach ($quote->groups as $g) {
                foreach ($g['items'] as $i) {
                    $lines[] = ['offer_id' => $i['offer_id'], 'qty' => $i['qty']];
                }
            }
            $timeout = (int) config('tolbazar.orders.accept_timeout_minutes');
            try {
                $reservations = $this->stock->reserve($lines, 'order', $orderUuid, now()->addMinutes($timeout + 10));
            } catch (ProblemException $e) {
                if (in_array($e->errorCode, ['INSUFFICIENT_STOCK', 'OFFER_UNAVAILABLE'], true)) {
                    throw ProblemException::make(409, 'STOCK_CHANGED');
                }
                throw $e;
            }

            $number = OrderNumbers::next();
            $order = Order::query()->forceCreate([
                'uuid' => $orderUuid, 'number' => $number, 'user_id' => $userId, 'status' => 'in_progress',
                'subtotal_amount' => $quote->subtotal(), 'delivery_fee_amount' => $quote->deliveryFee(),
                'discount_amount' => 0, 'stars_discount_amount' => $quote->starsDiscount(), 'total_amount' => $quote->total(),
                'stars_redeemed' => $coupon?->starsCost ?? 0, 'currency' => $quote->currency, 'payment_method' => $paymentMethod, 'customer_note' => $note,
                'idempotency_key' => $idempotencyKey, 'placed_at' => now(),
            ]);
            if ($address !== null) {
                DB::table('order_addresses')->insert([
                    'order_id' => $order->id, 'label' => $address->label, 'recipient_name' => $address->recipientName,
                    'recipient_phone' => $address->recipientPhone, 'province_id' => $address->provinceId,
                    'district_id' => $address->districtId, 'neighborhood_id' => $address->neighborhoodId,
                    'landmark' => $address->landmark, 'address_line' => $address->addressLine,
                    'location' => DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%.7F, %.7F), 4326)::geography', $address->lng, $address->lat)),
                ]);
            }

            $r = 0;
            $qtyByOffer = [];
            $vendorEvents = [];
            foreach ($quote->groups as $n => $g) {
                $voUuid = (string) Str::uuid7();
                $vo = VendorOrder::query()->forceCreate([
                    'uuid' => $voUuid, 'number' => $number.'-'.($n + 1), 'order_id' => $order->id,
                    'business_id' => $g['business_id'], 'store_id' => $g['store_id'],
                    'fulfillment_method' => $g['method'], 'status' => 'placed',
                    'subtotal_amount' => $g['subtotal'], 'delivery_fee_amount' => $g['fee'],
                    'discount_amount' => 0, 'stars_discount_amount' => $g['stars_discount'] ?? 0, 'total_amount' => $g['total'],
                    'currency' => $g['currency'],
                    'pickup_code_hash' => $g['method'] === FulfillmentOption::PICKUP ? PickupCodes::hash($voUuid, PickupCodes::for($voUuid)) : null,
                    'eta_min_minutes' => $g['eta'][0] ?? null, 'eta_max_minutes' => $g['eta'][1] ?? null,
                    'accept_by' => now()->addMinutes($timeout),
                ]);
                // Commission snapshot per item (FINANCE_ENGINE.md §4); the amount is charged at completion.
                $rates = $this->commission->forProducts((int) $g['business_id'], array_values(array_filter(array_column($g['items'], 'product_uuid'))));
                foreach ($g['items'] as $i) {
                    $rate = $rates[$i['product_uuid']] ?? null;
                    OrderItem::query()->create([
                        'vendor_order_id' => $vo->id, 'store_product_id' => $i['offer_id'],
                        'product_uuid' => $i['product_uuid'], 'variant_uuid' => $i['variant_uuid'],
                        'product_name_snapshot' => $i['name'], 'variant_snapshot' => (object) $i['variant'],
                        'image_snapshot' => $i['image'], 'unit_price_amount' => $i['unit_price'], 'qty' => $i['qty'],
                        'discount_amount' => $i['unit_discount'] * $i['qty'], 'line_total_amount' => $i['line_total'],
                        'reservation_uuid' => $reservations[$r++],
                        'commission_bps' => $rate->bps ?? 0, 'commission_rule_id' => $rate?->ruleId,
                    ]);
                    $qtyByOffer[$i['offer_id']] = ($qtyByOffer[$i['offer_id']] ?? 0) + $i['qty'];
                }
                OrderStatusHistory::query()->create([
                    'vendor_order_id' => $vo->id, 'from_status' => null, 'to_status' => 'placed',
                    'actor_type' => 'customer', 'actor_id' => $userId,
                ]);
                $vendorEvents[] = ['vendor_order_uuid' => $voUuid, 'number' => $vo->number, 'store_uuid' => $g['store']->uuid,
                    'business_id' => $g['business_id'], 'method' => $g['method'], 'total' => $g['total'], 'currency' => $g['currency']];
            }

            $this->cart->removeOrdered($userId, $qtyByOffer);
            $session->forceFill(['status' => 'placed', 'order_id' => $order->id])->save();

            $customer = $this->users->find($userId);
            Outbox::record('orders.order_placed', 'order', $orderUuid, [
                'order_uuid' => $orderUuid, 'number' => $number, 'customer_uuid' => $customer?->uuid,
                'total' => $order->total_amount, 'currency' => $order->currency, 'payment_method' => $paymentMethod,
                'vendor_orders' => $vendorEvents,
            ]);
            foreach ($vendorEvents as $e) {
                Outbox::record('orders.vendor_order_placed', 'vendor_order', $e['vendor_order_uuid'], $e + ['order_uuid' => $orderUuid]);
            }

            return $order;
        });
    }
}
