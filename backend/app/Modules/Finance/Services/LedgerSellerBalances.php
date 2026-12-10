<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Contracts\SellerBalances;

final class LedgerSellerBalances implements SellerBalances
{
    public function __construct(private readonly Ledger $ledger) {}

    public function commissionOwed(int $userId): int
    {
        return max(0, $this->ledger->balance(Account::sellerCommissionReceivable($userId)));
    }
}
