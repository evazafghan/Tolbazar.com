<?php

namespace App\Modules\Orders\Services;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderCancellation;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Orders\Models\Refund;
use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Stars\Contracts\StarCoupons;
use Illuminate\Support\Facades\DB;

/**
 * The vendor order state machine (SYSTEM_ARCHITECTURE.md §9.1). Every change locks the
 * parent order, then the vendor order, appends a history row, re-derives the parent status
 * and writes an outbox event, all in one transaction.
 *
 *   placed → accepted → preparing → ready → out_for_delivery → delivered   (courier steps from Delivery)
 *                                     ↑______________| (delivery failed: goods back at the store)
 *                              └──→ ready_for_pickup → picked_up → completed
 *   placed → rejected (vendor) | cancelled (customer, timeout)
 *   accepted/preparing/ready/ready_for_pickup → cancelled (vendor)
 *   delivered/picked_up → return_requested → returned (refund requested) | back
 *
 * Stock: reserved at placement, committed (sold) on accept, released on reject/cancel
 * before acceptance, restocked when an accepted order is cancelled.
 */
final class OrderTransitions
{
    public const ACTIVE = ['pending_payment', 'placed', 'accepted', 'preparing', 'ready', 'ready_for_pickup',
        'out_for_delivery', 'delivered', 'picked_up', 'return_requested'];

    private const ENDED_UNSUCCESSFULLY = ['rejected', 'cancelled', 'returned', 'refunded'];

    private const DELIVERY = ['platform_delivery', 'vendor_delivery'];

    public function __construct(
        private readonly StockLedger $stock,
        private readonly UserDirectory $users,
        private readonly StarCoupons $coupons,
    ) {}

    public function accept(VendorOrder $vo, int $actorId): VendorOrder
    {
        return $this->run($vo, ['placed'], 'accepted', 'vendor', $actorId, null, function (VendorOrder $vo) use ($actorId) {
            // Inventory rows are always locked in offer id order (as at placement) to avoid deadlocks.
            foreach ($vo->items()->reorder('store_product_id')->get() as $item) {
                try {
                    $this->stock->commit($item->reservation_uuid, $actorId);
                } catch (ProblemException $e) {
                    // The hold ran out (expired reservation): the order can no longer be accepted.
                    throw $e->errorCode === 'RESERVATION_NOT_ACTIVE' ? ProblemException::make(409, 'ORDER_EXPIRED') : $e;
                }
            }

            return ['accepted_at' => now()];
        });
    }

    public function reject(VendorOrder $vo, int $actorId, string $reasonCode, ?string $reason): VendorOrder
    {
        return $this->run($vo, ['placed'], 'rejected', 'vendor', $actorId, $reason, function (VendorOrder $vo) use ($actorId, $reasonCode, $reason) {
            $this->releaseAll($vo);
            $this->recordCancellation($vo, 'vendor', $actorId, $reasonCode, $reason);

            return ['cancelled_at' => now()];
        });
    }

    public function preparing(VendorOrder $vo, int $actorId): VendorOrder
    {
        return $this->run($vo, ['accepted'], 'preparing', 'vendor', $actorId);
    }

    public function ready(VendorOrder $vo, int $actorId): VendorOrder
    {
        $this->requireMethod($vo, self::DELIVERY);

        return $this->run($vo, ['accepted', 'preparing'], 'ready', 'vendor', $actorId, null, fn () => ['ready_at' => now()]);
    }

    public function readyForPickup(VendorOrder $vo, int $actorId): VendorOrder
    {
        $this->requireMethod($vo, ['pickup']);

        return $this->run($vo, ['accepted', 'preparing'], 'ready_for_pickup', 'vendor', $actorId, null, fn () => ['ready_at' => now()]);
    }

    /** The courier picked the goods up (called by the delivery engine). */
    public function outForDelivery(VendorOrder $vo, string $actorType, int $actorId): VendorOrder
    {
        $this->requireMethod($vo, self::DELIVERY);

        return $this->run($vo, ['ready'], 'out_for_delivery', $actorType, $actorId);
    }

    /** The customer gave the courier the delivery code: the return window starts. */
    public function delivered(VendorOrder $vo, string $actorType, int $actorId): VendorOrder
    {
        $this->requireMethod($vo, self::DELIVERY);

        return $this->run($vo, ['out_for_delivery'], 'delivered', $actorType, $actorId, null, fn () => ['handed_over_at' => now()]);
    }

    /** Delivery failed and the goods went back to the store; the store can send it again or cancel. */
    public function backToReady(VendorOrder $vo, string $actorType, int $actorId, string $reason): VendorOrder
    {
        $this->requireMethod($vo, self::DELIVERY);

        return $this->run($vo, ['out_for_delivery'], 'ready', $actorType, $actorId, $reason);
    }

    /** The customer shows the pickup code at the store. Wrong codes are counted and limited. */
    public function confirmPickup(VendorOrder $vo, int $actorId, string $code): VendorOrder
    {
        $this->requireMethod($vo, ['pickup']);
        $max = (int) config('tolbazar.orders.pickup_code_attempts');
        $wrong = DB::transaction(function () use ($vo, $code, $max) {
            $locked = VendorOrder::query()->whereKey($vo->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'ready_for_pickup') {
                return false;
            }
            if ($locked->pickup_attempts >= $max) {
                throw ProblemException::make(429, 'PICKUP_CODE_LOCKED');
            }
            if (PickupCodes::matches($locked->uuid, (string) $locked->pickup_code_hash, $code)) {
                return false;
            }
            $locked->forceFill(['pickup_attempts' => $locked->pickup_attempts + 1])->save();

            return true;
        });
        if ($wrong) {
            throw ProblemException::make(422, 'PICKUP_CODE_INVALID');
        }

        return $this->run($vo, ['ready_for_pickup'], 'picked_up', 'vendor', $actorId, null,
            fn () => ['handed_over_at' => now(), 'pickup_attempts' => 0]);
    }

    public function cancelByCustomer(VendorOrder $vo, int $userId, string $reasonCode, ?string $reason): VendorOrder
    {
        return $this->run($vo, ['placed'], 'cancelled', 'customer', $userId, $reason, function (VendorOrder $vo) use ($userId, $reasonCode, $reason) {
            $this->releaseAll($vo);
            $this->recordCancellation($vo, 'customer', $userId, $reasonCode, $reason);

            return ['cancelled_at' => now()];
        }, 'CANCEL_NOT_ALLOWED');
    }

    /** The vendor cancels an order it already accepted (e.g. it cannot fulfil it after all). */
    public function cancelByVendor(VendorOrder $vo, int $actorId, string $reasonCode, string $reason): VendorOrder
    {
        return $this->run($vo, ['accepted', 'preparing', 'ready', 'ready_for_pickup'], 'cancelled', 'vendor', $actorId, $reason,
            function (VendorOrder $vo) use ($actorId, $reasonCode, $reason) {
                $this->restockAll($vo, $actorId, 'order_cancelled');
                $this->recordCancellation($vo, 'vendor', $actorId, $reasonCode, $reason);

                return ['cancelled_at' => now()];
            }, 'CANCEL_NOT_ALLOWED');
    }

    /** Not accepted in time: cancelled by the system, stock released. */
    public function timeout(VendorOrder $vo): VendorOrder
    {
        return $this->run($vo, ['placed'], 'cancelled', 'system', null, 'Not accepted in time', function (VendorOrder $vo) {
            $this->releaseAll($vo);
            $this->recordCancellation($vo, 'system', null, 'ACCEPT_TIMEOUT', null);

            return ['cancelled_at' => now()];
        });
    }

    public function requestReturn(VendorOrder $vo, int $userId, string $reason): VendorOrder
    {
        $window = (int) config('tolbazar.orders.return_window_hours');

        return $this->run($vo, ['delivered', 'picked_up'], 'return_requested', 'customer', $userId, $reason, function (VendorOrder $vo) use ($window) {
            if ($vo->handed_over_at === null || $vo->handed_over_at->copy()->addHours($window)->isPast()) {
                throw ProblemException::make(409, 'RETURN_WINDOW_CLOSED');
            }

            return ['return_requested_at' => now()];
        }, 'RETURN_NOT_ALLOWED');
    }

    /**
     * The vendor takes the goods back: a refund for the whole vendor order is requested
     * (cash, as it was paid on delivery). Approval and payout come with Phase 9.
     */
    public function acceptReturn(VendorOrder $vo, int $actorId, bool $restock, ?string $note): VendorOrder
    {
        return $this->run($vo, ['return_requested'], 'returned', 'vendor', $actorId, $note, function (VendorOrder $vo) use ($actorId, $restock) {
            if ($restock) {
                $this->restockAll($vo, $actorId, 'order_returned');
            }
            $reason = OrderStatusHistory::query()->where('vendor_order_id', $vo->id)
                ->where('to_status', 'return_requested')->orderByDesc('id')->value('reason') ?? 'Return accepted';
            Refund::query()->create([
                'refundable_type' => 'vendor_order', 'refundable_id' => $vo->id, 'amount' => $vo->total_amount,
                'currency' => $vo->currency, 'method' => 'cash', 'status' => 'requested', 'reason' => $reason,
                'requested_by' => $actorId,
            ]);

            return [];
        });
    }

    /** The vendor declines the return; the order goes back to delivered / picked up. */
    public function rejectReturn(VendorOrder $vo, int $actorId, string $reason): VendorOrder
    {
        $back = $vo->fulfillment_method === 'pickup' ? 'picked_up' : 'delivered';

        return $this->run($vo, ['return_requested'], $back, 'vendor', $actorId, $reason, fn () => ['return_requested_at' => null]);
    }

    /** After the return window a handed-over order is completed (Stars, ratings and settlement follow). */
    public function complete(VendorOrder $vo): VendorOrder
    {
        return $this->run($vo, ['delivered', 'picked_up'], 'completed', 'system', null, null, function (VendorOrder $vo) {
            // Sales commission from the per-item snapshot (FINANCE_ENGINE.md §4).
            $items = $vo->items()->get(['line_total_amount', 'commission_bps', 'commission_rule_id']);
            $bps = $items->pluck('commission_bps')->unique();
            $rules = $items->pluck('commission_rule_id')->unique();

            return [
                'completed_at' => now(),
                'commission_amount' => $items->sum(fn ($i) => intdiv((int) $i->line_total_amount * (int) $i->commission_bps, 10_000)),
                // Order-level snapshot only when every item had the same rule.
                'commission_bps_snapshot' => $bps->count() === 1 ? (int) $bps->first() : null,
                'commission_rule_id' => $rules->count() === 1 ? $rules->first() : null,
            ];
        });
    }

    /**
     * @param  list<string>  $from
     * @param  (callable(VendorOrder): array<string,mixed>)|null  $effect  extra columns to set
     */
    private function run(VendorOrder $vo, array $from, string $to, string $actorType, ?int $actorId, ?string $reason = null,
        ?callable $effect = null, string $notAllowedCode = 'TRANSITION_NOT_ALLOWED'): VendorOrder
    {
        return DB::transaction(function () use ($vo, $from, $to, $actorType, $actorId, $reason, $effect, $notAllowedCode) {
            $order = Order::query()->whereKey($vo->order_id)->lockForUpdate()->firstOrFail();
            $locked = VendorOrder::query()->whereKey($vo->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $from, true)) {
                throw ProblemException::make(409, $notAllowedCode, ['status' => $locked->status, 'to' => $to]);
            }
            $extra = $effect ? $effect($locked) : [];
            $previous = $locked->status;
            $locked->forceFill(['status' => $to] + $extra)->save();
            OrderStatusHistory::query()->create([
                'vendor_order_id' => $locked->id, 'from_status' => $previous, 'to_status' => $to,
                'actor_type' => $actorType, 'actor_id' => $actorId, 'reason' => $reason !== null ? mb_substr($reason, 0, 500) : null,
            ]);
            $this->deriveParent($order);
            if ($order->status === 'cancelled' && (int) $order->stars_discount_amount > 0) {
                // Nothing was bought: the customer gets the Stars coupon back (STARS_ENGINE.md §4).
                $this->coupons->release($order->uuid);
            }

            $payload = ['vendor_order_uuid' => $locked->uuid, 'order_uuid' => $order->uuid, 'from' => $previous, 'to' => $to, 'actor' => $actorType];
            Outbox::record('orders.vendor_order_status_changed', 'vendor_order', $locked->uuid, $payload);
            if ($to === 'completed') {
                // Consumed by Stars (Phase 11), ratings (Phase 12) and settlement (Phase 9).
                Outbox::record('orders.vendor_order_completed', 'vendor_order', $locked->uuid, [
                    'vendor_order_uuid' => $locked->uuid, 'order_uuid' => $order->uuid, 'business_id' => $locked->business_id,
                    'customer_uuid' => $this->users->find((int) $order->user_id)?->uuid,
                    'amount' => $locked->subtotal_amount, 'total' => $locked->total_amount, 'currency' => $locked->currency,
                    'fulfillment_method' => $locked->fulfillment_method, 'delivery_fee' => $locked->delivery_fee_amount,
                    'commission' => (int) $locked->commission_amount,
                    'commission_rule_missing' => $locked->items()->whereNull('commission_rule_id')->exists(),
                    // Paid by TolBazar (Stars coupon); Finance moves it to the store's payable.
                    'stars_discount' => (int) $locked->stars_discount_amount,
                    // For the Stars first-order rule: this customer's completed store orders, this one included.
                    'customer_completed_orders' => VendorOrder::query()->where('status', 'completed')
                        ->whereIn('order_id', Order::query()->select('id')->where('user_id', $order->user_id))->count(),
                ]);
            }

            return $locked->refresh();
        });
    }

    /** Parent status from the children: any active → in_progress; all completed → completed; all ended → cancelled; else partially_completed. */
    private function deriveParent(Order $order): void
    {
        $statuses = VendorOrder::query()->where('order_id', $order->id)->pluck('status')->all();
        $status = match (true) {
            count(array_intersect($statuses, self::ACTIVE)) > 0 => 'in_progress',
            count(array_diff($statuses, ['completed'])) === 0 => 'completed',
            count(array_diff($statuses, self::ENDED_UNSUCCESSFULLY)) === 0 => 'cancelled',
            default => 'partially_completed',
        };
        if ($order->status !== $status) {
            $order->forceFill(['status' => $status])->save();
        }
    }

    private function releaseAll(VendorOrder $vo): void
    {
        foreach (OrderItem::query()->where('vendor_order_id', $vo->id)->orderBy('store_product_id')->get() as $item) {
            $this->stock->release($item->reservation_uuid);
        }
    }

    private function restockAll(VendorOrder $vo, int $actorId, string $reference): void
    {
        foreach (OrderItem::query()->where('vendor_order_id', $vo->id)->orderBy('store_product_id')->get() as $item) {
            $this->stock->restock((int) $item->store_product_id, (int) $item->qty, $reference, $vo->uuid, $actorId);
        }
    }

    private function recordCancellation(VendorOrder $vo, string $by, ?int $actorId, string $code, ?string $text): void
    {
        OrderCancellation::query()->create([
            'vendor_order_id' => $vo->id, 'requested_by' => $by, 'actor_id' => $actorId,
            'reason_code' => $code, 'reason_text' => $text !== null ? mb_substr($text, 0, 500) : null,
        ]);
    }

    /** @param list<string> $methods */
    private function requireMethod(VendorOrder $vo, array $methods): void
    {
        if (! in_array($vo->fulfillment_method, $methods, true)) {
            throw ProblemException::make(409, 'TRANSITION_NOT_ALLOWED', ['status' => $vo->status, 'fulfillment_method' => $vo->fulfillment_method]);
        }
    }
}
