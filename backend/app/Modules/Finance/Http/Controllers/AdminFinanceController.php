<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Delivery\Contracts\PlatformCouriers;
use App\Modules\Finance\Services\Account;
use App\Modules\Finance\Services\CashOperations;
use App\Modules\Finance\Services\FinancePresenter;
use App\Modules\Finance\Services\Ledger;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Contracts\UserSummary;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Finance staff: journal, balances, cash hand-ins, payouts, reconciliations (FINANCE_ENGINE.md §5–7). */
final class AdminFinanceController
{
    public function __construct(
        private readonly Ledger $ledger,
        private readonly CashOperations $cash,
        private readonly FinancePresenter $present,
        private readonly PlatformCouriers $couriers,
        private readonly VendorTenancy $tenancy,
        private readonly UserDirectory $users,
    ) {}

    public function journal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['sometimes', 'string', 'max:40'],
            'source_uuid' => ['sometimes', 'uuid'],
            'before' => ['sometimes', 'uuid'],
        ]);
        $q = DB::table('journal_entries')->orderByDesc('id')->limit(50)
            ->when($data['type'] ?? null, fn ($q, $t) => $q->where('entry_type', $t))
            ->when($data['source_uuid'] ?? null, fn ($q, $s) => $q->where('source_uuid', $s));
        if (isset($data['before'])) {
            $q->where('id', '<', DB::table('journal_entries')->where('uuid', $data['before'])->value('id') ?? 0);
        }

        return response()->json(['data' => $q->get()->map(fn ($e) => $this->present->entry($e, withLines: true))->all()]);
    }

    public function entry(string $entry): JsonResponse
    {
        $e = Str::isUuid($entry) ? DB::table('journal_entries')->where('uuid', $entry)->first() : null;
        if ($e === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }

        return response()->json(['data' => $this->present->entry($e, withLines: true)]);
    }

    public function reverse(Request $request, string $entry): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $admin = (int) $request->user()->getAuthIdentifier();
        $r = DB::transaction(function () use ($entry, $data, $admin) {
            $r = $this->ledger->reverse($entry, $data['reason'], $admin);
            Audit::record('finance.entry_reversed', after: ['entry' => $entry, 'reversal' => $r->uuid, 'reason' => $data['reason']]);

            return $r;
        });

        return response()->json(['data' => $this->present->entry($r, withLines: true)], 201);
    }

    /** Accounts with their natural balances; filter by owner type or code prefix. */
    public function accounts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'owner_type' => ['sometimes', Rule::in(['platform', 'driver', 'vendor', 'customer'])],
            'code' => ['sometimes', 'string', 'max:60'],
        ]);
        $rows = DB::table('ledger_accounts as a')->leftJoin('account_balances as b', 'b.ledger_account_id', '=', 'a.id')
            ->select('a.code', 'a.type', 'a.owner_type', 'a.owner_id', 'a.currency', 'b.balance')
            ->when($data['owner_type'] ?? null, fn ($q, $t) => $q->where('a.owner_type', $t))
            ->when($data['code'] ?? null, fn ($q, $c) => $q->where('a.code', 'like', str_replace(['%', '_'], ['\%', '\_'], $c).'%'))
            ->orderBy('a.code')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($a) => [
            'code' => $a->code, 'type' => $a->type, 'owner_type' => $a->owner_type,
            'balance' => FinancePresenter::money(Account::naturalFor($a->type, (int) ($a->balance ?? 0)), $a->currency),
        ])->all()]);
    }

    /** Completed sales charged with no commission rule (FINANCE_ENGINE.md §4). */
    public function commissionGaps(): JsonResponse
    {
        $rows = DB::table('commission_transactions')->where('rule_missing', true)->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn ($t) => [
            'stream' => $t->stream,
            'source' => ['type' => $t->source_type, 'uuid' => $t->source_uuid],
            'vendor_order_uuid' => $t->source_type === 'vendor_order' ? $t->source_uuid : null,
            'business' => $t->business_id ? $this->businessRef((int) $t->business_id) : null,
            'base' => FinancePresenter::money($t->base_amount, $t->currency),
            'created_at' => FinancePresenter::iso($t->created_at),
        ])->all()]);
    }

    public function remittances(): JsonResponse
    {
        return response()->json(['data' => DB::table('cod_remittances')->orderByDesc('id')->limit(100)->get()
            ->map(fn ($r) => $this->present->remittance($r))->all()]);
    }

    public function remit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'driver_uuid' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $r = $this->cash->remit($this->driverId($data['driver_uuid']), (int) $data['amount'], $this->admin($request), $data['note'] ?? null);

        return response()->json(['data' => $this->present->remittance($r)], 201);
    }

    public function sellerCommissionPayments(): JsonResponse
    {
        $rows = DB::table('seller_commission_payments')->orderByDesc('id')->limit(100)->get();
        $users = $this->users->findMany($rows->pluck('seller_id')->map(fn ($v) => (int) $v)->unique()->values()->all());

        return response()->json(['data' => $rows->map(fn ($p) => $this->sellerPayment($p, $users[(int) $p->seller_id] ?? null))->all()]);
    }

    /** A C2C seller hands in cash for the auction commission they owe (AUCTION_ENGINE.md §5). */
    public function recordSellerCommissionPayment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'seller_uuid' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $seller = $this->users->findByUuid($data['seller_uuid']) ?? throw ProblemException::make(404, 'NOT_FOUND');
        $p = $this->cash->sellerCommissionPayment($seller->id, (int) $data['amount'], $this->admin($request), $data['note'] ?? null);

        return response()->json(['data' => $this->sellerPayment($p, $seller)], 201);
    }

    private function sellerPayment(object $p, ?UserSummary $seller): array
    {
        return [
            'uuid' => $p->uuid, 'seller' => $seller ? ['uuid' => $seller->uuid, 'name' => $seller->name] : null,
            'amount' => FinancePresenter::money($p->amount, $p->currency), 'note' => $p->note,
            'journal_entry' => DB::table('journal_entries')->where('id', $p->journal_entry_id)->value('uuid'),
            'created_at' => FinancePresenter::iso($p->created_at),
        ];
    }

    public function driverPayouts(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['requested', 'paid', 'rejected'])]]);

        return response()->json(['data' => DB::table('driver_payouts')->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->limit(100)->get()->map(fn ($p) => $this->present->driverPayout($p))->all()]);
    }

    public function createDriverPayout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'driver_uuid' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::in(['cash', 'cod_offset'])],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $p = $this->cash->createDriverPayout($this->driverId($data['driver_uuid']), (int) $data['amount'], $data['method'], $this->admin($request), $data['note'] ?? null);

        return response()->json(['data' => $this->present->driverPayout($p)], 201);
    }

    public function payDriverPayout(Request $request, string $payout): JsonResponse
    {
        $data = $request->validate(['reference' => ['sometimes', 'nullable', 'string', 'max:120']]);

        return response()->json(['data' => $this->present->driverPayout($this->cash->payDriverPayout($payout, $this->admin($request), $data['reference'] ?? null))]);
    }

    public function rejectDriverPayout(Request $request, string $payout): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        return response()->json(['data' => $this->present->driverPayout($this->cash->rejectPayout('driver_payouts', $payout, $this->admin($request), $data['reason']))]);
    }

    public function vendorPayouts(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['requested', 'approved', 'paid', 'rejected'])]]);

        return response()->json(['data' => DB::table('vendor_payouts')->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->limit(100)->get()->map(fn ($p) => $this->present->vendorPayout($p, admin: true))->all()]);
    }

    public function approveVendorPayout(Request $request, string $payout): JsonResponse
    {
        return response()->json(['data' => $this->present->vendorPayout($this->cash->approveVendorPayout($payout, $this->admin($request)), admin: true)]);
    }

    public function payVendorPayout(Request $request, string $payout): JsonResponse
    {
        $data = $request->validate(['reference' => ['sometimes', 'nullable', 'string', 'max:120']]);

        return response()->json(['data' => $this->present->vendorPayout($this->cash->payVendorPayout($payout, $this->admin($request), $data['reference'] ?? null), admin: true)]);
    }

    public function rejectVendorPayout(Request $request, string $payout): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        return response()->json(['data' => $this->present->vendorPayout($this->cash->rejectPayout('vendor_payouts', $payout, $this->admin($request), $data['reason']), admin: true)]);
    }

    public function reconciliations(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['matched', 'open', 'resolved'])]]);

        return response()->json(['data' => DB::table('financial_reconciliations')->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('period')->orderBy('type')->limit(100)->get()->map(fn ($r) => $this->reconciliation($r))->all()]);
    }

    public function resolve(Request $request, string $reconciliation): JsonResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'min:5', 'max:1000']]);
        $admin = $this->admin($request);
        $r = DB::transaction(function () use ($reconciliation, $data, $admin) {
            $r = Str::isUuid($reconciliation) ? DB::table('financial_reconciliations')->where('uuid', $reconciliation)->lockForUpdate()->first() : null;
            if ($r === null) {
                throw ProblemException::make(404, 'NOT_FOUND');
            }
            if ($r->status !== 'open') {
                throw ProblemException::make(409, 'RECONCILIATION_NOT_OPEN', ['status' => $r->status]);
            }
            DB::table('financial_reconciliations')->where('id', $r->id)->update([
                'status' => 'resolved', 'resolved_by' => $admin, 'resolved_at' => now(), 'notes' => $data['notes'], 'updated_at' => now(),
            ]);
            Audit::record('finance.reconciliation_resolved', after: ['reconciliation' => $r->uuid, 'notes' => $data['notes']]);

            return DB::table('financial_reconciliations')->where('id', $r->id)->first();
        });

        return response()->json(['data' => $this->reconciliation($r)]);
    }

    private function reconciliation(object $r): array
    {
        return [
            'uuid' => $r->uuid, 'type' => $r->type, 'period' => $r->period, 'status' => $r->status,
            'expected' => FinancePresenter::money($r->expected_amount),
            'actual' => FinancePresenter::money($r->actual_amount),
            'difference' => FinancePresenter::money($r->difference),
            'details' => json_decode($r->details ?? '{}', true), 'notes' => $r->notes,
            'resolved_at' => FinancePresenter::iso($r->resolved_at), 'created_at' => FinancePresenter::iso($r->created_at),
        ];
    }

    private function businessRef(int $id): ?array
    {
        $b = $this->tenancy->businessSummary($id);

        return $b ? ['uuid' => $b['uuid'], 'display_name' => $b['display_name']] : null;
    }

    private function driverId(string $uuid): int
    {
        return $this->couriers->idByUuid($uuid) ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function admin(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
