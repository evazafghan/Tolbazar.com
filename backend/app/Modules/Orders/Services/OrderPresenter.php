<?php

namespace App\Modules\Orders\Services;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Shared\Support\MoneyPresenter as M;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Contracts\FulfillmentQuotes;
use App\Modules\Vendor\Contracts\StoreFulfillment;
use App\Modules\Vendor\Contracts\TenantStore;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Support\Facades\DB;

/** JSON views of orders for the customer and for the vendor. */
final class OrderPresenter
{
    private const CUSTOMER_PICKUP_CODE = ['placed', 'accepted', 'preparing', 'ready_for_pickup'];

    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly GeoDirectory $geo,
        private readonly FulfillmentQuotes $fulfillment,
    ) {}

    /** @param iterable<Order> $orders */
    public function customerList(iterable $orders): array
    {
        $orders = collect($orders);
        $vos = VendorOrder::query()->whereIn('order_id', $orders->pluck('id'))->orderBy('id')->get()->groupBy('order_id');
        $stores = $this->stores($vos->flatten()->pluck('store_id')->all());

        return $orders->map(fn (Order $o) => $this->orderSummary($o) + [
            'vendor_orders' => ($vos[$o->id] ?? collect())->map(fn (VendorOrder $vo) => [
                'uuid' => $vo->uuid, 'number' => $vo->number, 'status' => $vo->status,
                'fulfillment_method' => $vo->fulfillment_method, 'store' => $this->storeRef($stores[$vo->store_id] ?? null),
                'total' => M::present($vo->total_amount, $vo->currency),
            ])->values()->all(),
        ])->values()->all();
    }

    public function customerOrder(Order $o): array
    {
        $vos = VendorOrder::query()->where('order_id', $o->id)->with(['items', 'history', 'cancellation', 'refunds'])->orderBy('id')->get();
        $stores = $this->stores($vos->pluck('store_id')->all());
        $pickupInfo = $this->pickupInfo($vos->where('fulfillment_method', 'pickup')->pluck('store_id')->all());
        $window = (int) config('tolbazar.orders.return_window_hours');

        return $this->orderSummary($o) + [
            'note' => $o->customer_note,
            'address' => $this->address($o->id),
            'vendor_orders' => $vos->map(function (VendorOrder $vo) use ($stores, $pickupInfo, $window) {
                $returnBy = $vo->handed_over_at?->copy()->addHours($window);

                return $this->vendorOrderCore($vo, $stores[$vo->store_id] ?? null) + [
                    'pickup' => $vo->fulfillment_method === 'pickup' ? [
                        'code' => in_array($vo->status, self::CUSTOMER_PICKUP_CODE, true) ? PickupCodes::for($vo->uuid) : null,
                        'address' => $pickupInfo[$vo->store_id]['address'] ?? null,
                        'phone' => $pickupInfo[$vo->store_id]['phone'] ?? null,
                        'instructions' => Translations::resolve($pickupInfo[$vo->store_id]['instructions'] ?? null),
                    ] : null,
                    'can_cancel' => $vo->status === 'placed',
                    'can_request_return' => in_array($vo->status, ['delivered', 'picked_up'], true) && $returnBy?->isFuture(),
                    'return_deadline' => in_array($vo->status, ['delivered', 'picked_up'], true) ? $returnBy?->toIso8601ZuluString() : null,
                    'history' => $vo->history->map(fn ($h) => ['status' => $h->to_status, 'at' => $h->created_at->toIso8601ZuluString()])->all(),
                ];
            })->all(),
        ];
    }

    /** Staff view (ADMIN_DASHBOARD.md §3): everything except pickup codes, with the full history. */
    public function adminOrder(Order $o, ?array $customer): array
    {
        $vos = VendorOrder::query()->where('order_id', $o->id)->with(['items', 'history', 'cancellation', 'refunds'])->orderBy('id')->get();
        $stores = $this->stores($vos->pluck('store_id')->all());

        return $this->orderSummary($o) + [
            'customer' => $customer,
            'note' => $o->customer_note,
            'address' => $this->address($o->id),
            'vendor_orders' => $vos->map(fn (VendorOrder $vo) => $this->vendorOrderCore($vo, $stores[$vo->store_id] ?? null) + [
                'commission' => $vo->commission_amount === null ? null : M::present($vo->commission_amount, $vo->currency),
                'history' => $vo->history->map(fn ($h) => [
                    'from' => $h->from_status, 'status' => $h->to_status, 'actor' => $h->actor_type, 'reason' => $h->reason,
                    'at' => $h->created_at->toIso8601ZuluString(),
                ])->all(),
            ])->all(),
        ];
    }

    /** @param iterable<Order> $orders */
    public function adminList(iterable $orders, array $customers): array
    {
        $orders = collect($orders);
        $vos = VendorOrder::query()->whereIn('order_id', $orders->pluck('id'))->orderBy('id')->get()->groupBy('order_id');
        $stores = $this->stores($vos->flatten()->pluck('store_id')->all());

        return $orders->map(fn (Order $o) => $this->orderSummary($o) + [
            'customer' => $customers[$o->user_id] ?? null,
            'vendor_orders' => ($vos[$o->id] ?? collect())->map(fn (VendorOrder $vo) => [
                'uuid' => $vo->uuid, 'number' => $vo->number, 'status' => $vo->status,
                'fulfillment_method' => $vo->fulfillment_method, 'store' => $this->storeRef($stores[$vo->store_id] ?? null),
                'total' => M::present($vo->total_amount, $vo->currency),
            ])->values()->all(),
        ])->values()->all();
    }

    public function vendorOrder(VendorOrder $vo, bool $full = true): array
    {
        $order = $vo->order;
        $core = $this->vendorOrderCore($vo, $this->stores([$vo->store_id])[$vo->store_id] ?? null) + [
            'order_number' => $order->number,
            'payment_method' => $order->payment_method,
            'accept_by' => $vo->status === 'placed' ? $vo->accept_by?->toIso8601ZuluString() : null,
            'allowed_actions' => self::vendorActions($vo),
        ];
        if (! $full) {
            return $core;
        }

        return $core + [
            'note' => $order->customer_note,
            // The delivery address is only shared with the store that delivers.
            'delivery_address' => $vo->fulfillment_method === 'vendor_delivery' ? $this->address($order->id) : null,
            'history' => $vo->history->map(fn ($h) => [
                'from' => $h->from_status, 'status' => $h->to_status, 'actor' => $h->actor_type, 'reason' => $h->reason,
                'at' => $h->created_at->toIso8601ZuluString(),
            ])->all(),
        ];
    }

    /** @return list<string> */
    public static function vendorActions(VendorOrder $vo): array
    {
        $pickup = $vo->fulfillment_method === 'pickup';

        return match ($vo->status) {
            'placed' => ['accept', 'reject'],
            'accepted' => ['preparing', $pickup ? 'ready-for-pickup' : 'ready', 'cancel'],
            'preparing' => [$pickup ? 'ready-for-pickup' : 'ready', 'cancel'],
            'ready' => ['cancel'],
            'ready_for_pickup' => ['pickup-confirm', 'cancel'],
            'return_requested' => ['accept-return', 'reject-return'],
            default => [],
        };
    }

    private function orderSummary(Order $o): array
    {
        $c = $o->currency;

        return [
            'uuid' => $o->uuid, 'number' => $o->number, 'status' => $o->status, 'payment_method' => $o->payment_method,
            'placed_at' => $o->placed_at->toIso8601ZuluString(),
            'totals' => [
                'subtotal' => M::present($o->subtotal_amount, $c), 'delivery_fee' => M::present($o->delivery_fee_amount, $c),
                'discount' => M::present($o->discount_amount, $c), 'stars_discount' => M::present($o->stars_discount_amount, $c),
                'total' => M::present($o->total_amount, $c),
            ],
        ];
    }

    private function vendorOrderCore(VendorOrder $vo, ?TenantStore $store): array
    {
        $c = $vo->currency;

        return [
            'uuid' => $vo->uuid, 'number' => $vo->number, 'status' => $vo->status,
            'fulfillment_method' => $vo->fulfillment_method, 'store' => $this->storeRef($store),
            'created_at' => $vo->created_at->toIso8601ZuluString(),
            'eta_minutes' => $vo->eta_min_minutes !== null ? ['min' => $vo->eta_min_minutes, 'max' => $vo->eta_max_minutes] : null,
            'items' => $vo->items->map(fn (OrderItem $i) => [
                'product_uuid' => $i->product_uuid, 'variant_uuid' => $i->variant_uuid,
                'name' => Translations::resolve($i->product_name_snapshot), 'variant' => (object) ($i->variant_snapshot ?? []),
                'image' => $i->image_snapshot, 'qty' => $i->qty,
                'unit_price' => M::present($i->unit_price_amount, $c), 'discount' => M::present($i->discount_amount, $c),
                'line_total' => M::present($i->line_total_amount, $c),
            ])->all(),
            'totals' => [
                'subtotal' => M::present($vo->subtotal_amount, $c), 'delivery_fee' => M::present($vo->delivery_fee_amount, $c),
                'discount' => M::present($vo->discount_amount, $c), 'stars_discount' => M::present($vo->stars_discount_amount, $c),
                'total' => M::present($vo->total_amount, $c),
            ],
            'cancellation' => $vo->cancellation ? [
                'by' => $vo->cancellation->requested_by, 'reason_code' => $vo->cancellation->reason_code, 'reason' => $vo->cancellation->reason_text,
            ] : null,
            'refunds' => $vo->refunds->map(fn ($r) => [
                'uuid' => $r->uuid, 'amount' => M::present($r->amount, $r->currency), 'method' => $r->method, 'status' => $r->status,
            ])->all(),
        ];
    }

    private function address(int $orderId): ?array
    {
        $a = DB::table('order_addresses')->where('order_id', $orderId)
            ->selectRaw('*, ST_Y(location::geometry) AS lat, ST_X(location::geometry) AS lng')->first();
        if ($a === null) {
            return null;
        }

        return [
            'label' => $a->label, 'recipient_name' => $a->recipient_name, 'recipient_phone' => $a->recipient_phone,
            'province_code' => $this->geo->provinceById((int) $a->province_id)?->code,
            'landmark' => $a->landmark, 'address_line' => $a->address_line,
            'lat' => round((float) $a->lat, 7), 'lng' => round((float) $a->lng, 7),
        ];
    }

    /** @return array<int,TenantStore> */
    private function stores(array $ids): array
    {
        return $this->tenancy->storesByIds(array_values(array_unique(array_map('intval', $ids))));
    }

    private function storeRef(?TenantStore $s): ?array
    {
        return $s ? ['uuid' => $s->uuid, 'slug' => $s->slug, 'name' => Translations::resolve($s->name)] : null;
    }

    /** @return array<int,array{address:string,phone:string,instructions:?array}> */
    private function pickupInfo(array $storeIds): array
    {
        return array_map(fn (StoreFulfillment $f) => [
            'address' => $f->addressText, 'phone' => $f->phone, 'instructions' => $f->pickupInstructions,
        ], $this->fulfillment->forStores(array_values(array_unique(array_map('intval', $storeIds))), null, null, []));
    }
}
