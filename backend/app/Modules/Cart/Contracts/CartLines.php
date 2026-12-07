<?php

namespace App\Modules\Cart\Contracts;

/** A signed-in customer's cart lines, for checkout. */
interface CartLines
{
    /** @return list<array{offer_id:int,qty:int}> in the order they were added */
    public function forUser(int $userId): array;

    /**
     * Removes ordered quantities after an order is placed: a line drops by the ordered
     * quantity and disappears at zero. Runs inside the caller's transaction.
     *
     * @param  array<int,int>  $qtyByOffer
     */
    public function removeOrdered(int $userId, array $qtyByOffer): void;
}
