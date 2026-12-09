<?php

namespace App\Modules\Identity\Contracts;

/** Read/lookup access to users for other modules. */
interface UserDirectory
{
    public function find(int $id): ?UserSummary;

    public function findByUuid(string $uuid): ?UserSummary;

    /** @param list<int> $ids  @return array<int, UserSummary> keyed by id */
    public function findMany(array $ids): array;

    /** @param string $phone any accepted format; normalized internally */
    public function findByPhone(string $phone): ?UserSummary;

    /**
     * Returns the user with this phone, creating an unverified account if none exists
     * (used for invitations; the person verifies the phone when they first sign in).
     */
    public function findOrCreateByPhone(string $phone): UserSummary;

    /** Customer accounts created in [from, to) (admin dashboard). */
    public function countCustomersCreated(\DateTimeInterface $from, \DateTimeInterface $to): int;
}
