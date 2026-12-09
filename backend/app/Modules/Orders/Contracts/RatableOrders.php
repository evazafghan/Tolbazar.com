<?php

namespace App\Modules\Orders\Contracts;

/** Read-only: a customer's store orders that ratings may refer to. */
interface RatableOrders
{
    /** The customer's store order by public uuid (null if it is not theirs). */
    public function forCustomer(int $userId, string $vendorOrderUuid): ?RatableOrder;

    /**
     * The customer's store orders handed over or completed since $since (newest first), at most $limit.
     *
     * @return list<RatableOrder>
     */
    public function recentForCustomer(int $userId, \DateTimeInterface $since, int $limit): array;

    /** @param list<int> $ids @return array<int, RatableOrder> */
    public function byIds(array $ids): array;
}
