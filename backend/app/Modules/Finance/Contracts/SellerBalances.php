<?php

namespace App\Modules\Finance\Contracts;

/** What a C2C seller owes TolBazar in auction commission, from the ledger (minor units). */
interface SellerBalances
{
    public function commissionOwed(int $userId): int;
}
