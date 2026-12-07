<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Contracts\CourierBalances;

final class LedgerCourierBalances implements CourierBalances
{
    public function __construct(private readonly Ledger $ledger) {}

    public function forDriver(int $driverId): array
    {
        return [
            'owed' => $this->ledger->balance(Account::driverPayable($driverId)),
            'cash_held' => $this->ledger->balance(Account::driverCodHeld($driverId)),
            'currency' => 'AFN',
        ];
    }
}
