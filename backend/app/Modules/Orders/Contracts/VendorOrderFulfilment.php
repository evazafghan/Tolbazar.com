<?php

namespace App\Modules\Orders\Contracts;

/**
 * Lets the delivery engine read delivery orders and move them through the courier steps.
 * Each call runs the Orders state machine (history row, parent status, outbox event) inside
 * the caller's transaction, so a delivery job and its vendor order change together.
 */
interface VendorOrderFulfilment
{
    public function find(int $vendorOrderId): ?DeliverableOrder;

    public function findByUuid(string $vendorOrderUuid): ?DeliverableOrder;

    /** ready → out_for_delivery (the courier picked the goods up). */
    public function outForDelivery(int $vendorOrderId, string $actorType, int $actorUserId): void;

    /** out_for_delivery → delivered (the customer gave the delivery code). */
    public function delivered(int $vendorOrderId, string $actorType, int $actorUserId): void;

    /** out_for_delivery → ready (delivery failed; the goods went back to the store). */
    public function backToReady(int $vendorOrderId, string $actorType, int $actorUserId, string $reason): void;

    /** Whether the customer owns this vendor order (for customer tracking). */
    public function ownedBy(string $orderUuid, string $vendorOrderUuid, int $userId): ?DeliverableOrder;
}
