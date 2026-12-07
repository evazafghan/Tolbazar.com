<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Services\Account;
use App\Modules\Finance\Services\CashOperations;
use App\Modules\Finance\Services\FinancePresenter;
use App\Modules\Finance\Services\Ledger;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** A business's statement and payouts (FINANCE_ENGINE.md §7). Business-scoped: 404 across businesses. */
final class VendorFinanceController
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly Ledger $ledger,
        private readonly CashOperations $cash,
        private readonly FinancePresenter $present,
    ) {}

    public function statement(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'finance.view');
        $sales = DB::table('commission_transactions')->where('business_id', $b->id)->where('stream', 'product')
            ->orderByDesc('id')->limit(100)->get();
        $totals = DB::selectOne("SELECT count(*) AS orders, coalesce(sum(base_amount), 0)::bigint AS sales, coalesce(sum(amount), 0)::bigint AS commission
                                   FROM commission_transactions WHERE business_id = ? AND stream = 'product'", [$b->id]);
        $paid = (int) DB::table('vendor_payouts')->where('business_id', $b->id)->where('status', 'paid')->sum('amount');

        return response()->json([
            'data' => [
                'payable' => FinancePresenter::money($this->ledger->balance(Account::vendorPayable($b->id))),
                'commission_owed' => FinancePresenter::money(max(0, $this->ledger->balance(Account::vendorReceivable($b->id)))),
                'available_for_payout' => FinancePresenter::money($this->cash->vendorAvailable($b->id)),
                'totals' => [
                    'completed_orders' => (int) $totals->orders,
                    'sales' => FinancePresenter::money($totals->sales),
                    'commission' => FinancePresenter::money($totals->commission),
                    'paid_out' => FinancePresenter::money($paid),
                ],
                'sales' => $sales->map(fn ($t) => [
                    'vendor_order_uuid' => $t->source_uuid,
                    'sales' => FinancePresenter::money($t->base_amount, $t->currency),
                    'commission' => FinancePresenter::money($t->amount, $t->currency),
                    'settled_at' => FinancePresenter::iso($t->created_at),
                ])->all(),
            ],
        ]);
    }

    public function payouts(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'finance.view');

        return response()->json(['data' => DB::table('vendor_payouts')->where('business_id', $b->id)->orderByDesc('id')->limit(100)->get()
            ->map(fn ($p) => $this->present->vendorPayout($p))->all()]);
    }

    public function requestPayout(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'finance.payouts');
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $p = $this->cash->requestVendorPayout($b->id, (int) $data['amount'], (int) $request->user()->getAuthIdentifier(), $data['note'] ?? null);

        return response()->json(['data' => $this->present->vendorPayout($p)], 201);
    }
}
