<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Contracts\DeliverableOrder;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Orders\Models\VendorOrder;
use Illuminate\Support\Facades\DB;

final class EloquentVendorOrderFulfilment implements VendorOrderFulfilment
{
    public function __construct(private readonly OrderTransitions $transitions) {}

    public function find(int $vendorOrderId): ?DeliverableOrder
    {
        return $this->load('vo.id = ?', [$vendorOrderId]);
    }

    public function findByUuid(string $vendorOrderUuid): ?DeliverableOrder
    {
        return $this->load('vo.uuid = ?', [$vendorOrderUuid]);
    }

    public function ownedBy(string $orderUuid, string $vendorOrderUuid, int $userId): ?DeliverableOrder
    {
        return $this->load('vo.uuid = ? AND o.uuid = ? AND o.user_id = ?', [$vendorOrderUuid, $orderUuid, $userId]);
    }

    public function outForDelivery(int $vendorOrderId, string $actorType, int $actorUserId): void
    {
        $this->transitions->outForDelivery(VendorOrder::query()->findOrFail($vendorOrderId), $actorType, $actorUserId);
    }

    public function delivered(int $vendorOrderId, string $actorType, int $actorUserId): void
    {
        $this->transitions->delivered(VendorOrder::query()->findOrFail($vendorOrderId), $actorType, $actorUserId);
    }

    public function backToReady(int $vendorOrderId, string $actorType, int $actorUserId, string $reason): void
    {
        $this->transitions->backToReady(VendorOrder::query()->findOrFail($vendorOrderId), $actorType, $actorUserId, $reason);
    }

    /** @param list<mixed> $bindings */
    private function load(string $where, array $bindings): ?DeliverableOrder
    {
        $r = DB::selectOne(
            "SELECT vo.id, vo.uuid, vo.number, o.uuid AS order_uuid, o.user_id, vo.business_id, vo.store_id,
                    vo.fulfillment_method, vo.status, vo.delivery_fee_amount, vo.total_amount, vo.currency, vo.eta_max_minutes,
                    o.payment_method, a.recipient_name, a.recipient_phone, a.landmark, a.address_line, a.province_id,
                    ST_Y(a.location::geometry) AS lat, ST_X(a.location::geometry) AS lng
               FROM vendor_orders vo
               JOIN orders o ON o.id = vo.order_id
               LEFT JOIN order_addresses a ON a.order_id = o.id
              WHERE $where",
            $bindings,
        );
        if ($r === null || $r->lat === null) {
            return null; // not found, or a pickup-only order without an address
        }

        return new DeliverableOrder(
            (int) $r->id, $r->uuid, $r->number, $r->order_uuid, (int) $r->user_id, (int) $r->business_id, (int) $r->store_id,
            $r->fulfillment_method, $r->status, (int) $r->delivery_fee_amount,
            $r->payment_method === 'cod' ? (int) $r->total_amount : 0, $r->currency,
            (float) $r->lat, (float) $r->lng, $r->recipient_name, $r->recipient_phone, $r->landmark, $r->address_line,
            (int) $r->province_id, $r->eta_max_minutes !== null ? (int) $r->eta_max_minutes : null,
        );
    }
}
