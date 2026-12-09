<?php

namespace App\Modules\Finance\Contracts;

use Carbon\CarbonImmutable;

/**
 * Ledger figures for the admin finance report (ADMIN_DASHBOARD.md §3), in integer minor units.
 * `period` sums journal lines posted in [from, to); `balances` are current account balances.
 */
interface FinanceSummary
{
    /**
     * @return array{
     *   currency:string,
     *   period:array{commission:int, stars_promotions:int, refunded_delivery_fees:int, entries:array<string,int>},
     *   balances:array{cash:int, cod_held_by_drivers:int, vendor_payable:int, vendor_receivable:int, driver_payable:int,
     *     customer_refund_payable:int, seller_commission_receivable:int, orders_in_progress:int},
     *   pending:array{vendor_payouts:int, vendor_payouts_count:int, driver_payouts:int, driver_payouts_count:int,
     *     open_reconciliations:int}
     * }
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array;
}
