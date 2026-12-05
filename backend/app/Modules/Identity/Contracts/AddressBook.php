<?php

namespace App\Modules\Identity\Contracts;

/** Customers' saved addresses, for checkout. */
interface AddressBook
{
    /** The address if it belongs to $userId, else null (never another user's address). */
    public function forUser(int $userId, string $addressUuid): ?AddressSnapshot;
}
