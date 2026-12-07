<?php

namespace App\Modules\Finance\Contracts;

/** What TolBazar owes a platform driver and the cash the driver holds, from the ledger. */
interface CourierBalances
{
    /** @return array{owed: int, cash_held: int, currency: string} minor units */
    public function forDriver(int $driverId): array;
}
