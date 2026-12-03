<?php

namespace App\Modules\Search\Services;

use App\Modules\Shared\Outbox\OutboxMessage;

/** Outbox listeners: map domain events to the offers whose index documents must refresh. */
final class SearchProjector
{
    public const EVENTS = [
        'catalog.product_status_changed' => ['product_id', 'product_id'],
        'catalog.product_updated' => ['product_id', 'product_id'],
        'inventory.offer_changed' => ['offer_id', 'offer_id'],
        'inventory.discounts_changed' => ['business_id', 'business_id'],
        'vendor.store_updated' => ['store_id', 'store_id'],
        'vendor.business_approved' => ['business_id', 'business_id'],
        'vendor.business_suspended' => ['business_id', 'business_id'],
        'vendor.business_reinstated' => ['business_id', 'business_id'],
        'vendor.business_rejected' => ['business_id', 'business_id'],
    ];

    public function __construct(private readonly OfferIndexer $indexer) {}

    public function handle(string $event, OutboxMessage $message): void
    {
        [$column, $key] = self::EVENTS[$event];
        if (isset($message->payload[$key])) {
            $this->indexer->syncWhere($column, (int) $message->payload[$key]);
        }
    }
}
