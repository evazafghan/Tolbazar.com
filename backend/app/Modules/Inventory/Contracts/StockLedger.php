<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Shared\Errors\ProblemException;
use DateTimeInterface;

/**
 * Stock reservations for checkout and orders (used from Phase 7).
 * All methods must run inside the caller's database transaction.
 */
interface StockLedger
{
    /**
     * Holds stock for several offers, all or nothing. Rows are locked in id order to avoid deadlocks.
     *
     * @param  list<array{offer_id:int,qty:int}>  $lines
     * @return list<string> reservation uuids, in the order of $lines
     *
     * @throws ProblemException 409 INSUFFICIENT_STOCK / OFFER_UNAVAILABLE
     */
    public function reserve(array $lines, string $referenceType, string $referenceId, ?DateTimeInterface $expiresAt = null): array;

    /** Turns an active reservation into a sale (stock leaves on_hand). */
    public function commit(string $reservationUuid, ?int $actorId = null): void;

    /** Gives an active reservation back. Idempotent for already released/expired ones. */
    public function release(string $reservationUuid): void;

    /**
     * Puts sold stock back (movement type `return`), e.g. an accepted order cancelled later or
     * a returned item the vendor can sell again. The caller guarantees it runs once per event.
     * No-op for offers whose stock is not tracked.
     */
    public function restock(int $offerId, int $qty, string $referenceType, string $referenceId, ?int $actorId = null): void;

    /** Expires overdue active reservations; returns how many. */
    public function expireDue(?DateTimeInterface $now = null): int;
}
