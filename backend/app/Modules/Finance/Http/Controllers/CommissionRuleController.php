<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Finance\Services\FinancePresenter;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sales commission rules (FINANCE_ENGINE.md §4). A new rule stays pending until a different
 * admin approves it; retiring ends its validity. Orders keep the rate they were placed with.
 */
final class CommissionRuleController
{
    public function __construct(
        private readonly FinancePresenter $present,
        private readonly ProductCatalog $catalog,
        private readonly VendorTenancy $tenancy,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'active', 'rejected', 'retired'])],
            'stream' => ['sometimes', Rule::in(['product', 'auction'])],
        ]);

        return response()->json(['data' => DB::table('commission_rules')->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['stream'] ?? null, fn ($q, $s) => $q->where('stream', $s))
            ->orderByDesc('id')->limit(200)->get()->map(fn ($r) => $this->present->rule($r))->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'stream' => ['sometimes', Rule::in(['product', 'auction'])],
            // Auction sellers are individuals: auction rules are global or per category.
            'scope' => ['required', Rule::in(($request->input('stream') === 'auction') ? ['global', 'category'] : ['global', 'category', 'business'])],
            'scope_uuid' => ['required_unless:scope,global', 'prohibited_if:scope,global', 'uuid'],
            'rate_bps' => ['required', 'integer', 'between:0,10000'],
            'priority' => ['sometimes', 'integer', 'between:-1000,1000'],
            'valid_from' => ['sometimes', 'date'],
            'valid_to' => ['sometimes', 'nullable', 'date', 'after:valid_from'],
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $scopeId = match ($data['scope']) {
            'category' => $this->catalog->categoryIdByUuid($data['scope_uuid']),
            'business' => $this->tenancy->businessIdByUuid($data['scope_uuid']),
            default => null,
        };
        if ($data['scope'] !== 'global' && $scopeId === null) {
            throw ValidationException::withMessages(['scope_uuid' => __('validation.exists', ['attribute' => 'scope_uuid'])]);
        }
        $from = isset($data['valid_from']) ? now()->parse($data['valid_from']) : now();
        if (isset($data['valid_to']) && now()->parse($data['valid_to'])->lte($from)) {
            throw ValidationException::withMessages(['valid_to' => __('validation.after', ['attribute' => 'valid_to', 'date' => 'valid_from'])]);
        }
        $uuid = (string) Str::uuid7();
        DB::table('commission_rules')->insert([
            'uuid' => $uuid, 'stream' => $data['stream'] ?? 'product', 'scope' => $data['scope'], 'scope_id' => $scopeId, 'rate_bps' => $data['rate_bps'],
            'priority' => $data['priority'] ?? 0, 'valid_from' => $from, 'valid_to' => $data['valid_to'] ?? null,
            'note' => $data['note'], 'proposed_by' => $request->user()->getAuthIdentifier(),
        ]);
        Audit::record('finance.commission_rule_proposed', after: ['rule' => $uuid] + $data);

        return response()->json(['data' => $this->present->rule(DB::table('commission_rules')->where('uuid', $uuid)->first())], 201);
    }

    public function approve(Request $request, string $rule): JsonResponse
    {
        $admin = (int) $request->user()->getAuthIdentifier();

        return $this->decide($rule, function (object $r) use ($admin) {
            if ((int) $r->proposed_by === $admin) {
                throw ProblemException::make(409, 'SECOND_APPROVER_REQUIRED');
            }

            return ['status' => 'active', 'approved_by' => $admin, 'approved_at' => now()];
        }, 'finance.commission_rule_approved');
    }

    public function reject(Request $request, string $rule): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        return $this->decide($rule, fn () => ['status' => 'rejected'], 'finance.commission_rule_rejected', $request->input('reason'));
    }

    /** Ends an active rule now. One admin is enough: it can only stop a rate, never raise one. */
    public function retire(Request $request, string $rule): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $admin = (int) $request->user()->getAuthIdentifier();

        return $this->decide($rule, fn (object $r) => [
            'status' => 'retired', 'retired_by' => $admin,
            // Ends now; a rule that has not started yet ends one second after its start (valid_to > valid_from).
            'valid_to' => $r->valid_to !== null && now()->parse($r->valid_to)->isPast() ? $r->valid_to : max(now(), now()->parse($r->valid_from)->addSecond()),
        ], 'finance.commission_rule_retired', $request->input('reason'), from: 'active');
    }

    private function decide(string $uuid, callable $change, string $action, ?string $reason = null, string $from = 'pending'): JsonResponse
    {
        $r = DB::transaction(function () use ($uuid, $change, $action, $reason, $from) {
            $r = Str::isUuid($uuid) ? DB::table('commission_rules')->where('uuid', $uuid)->lockForUpdate()->first() : null;
            if ($r === null) {
                throw ProblemException::make(404, 'NOT_FOUND');
            }
            if ($r->status !== $from) {
                throw ProblemException::make(409, 'RULE_STATUS_CONFLICT', ['status' => $r->status]);
            }
            $set = $change($r);
            DB::table('commission_rules')->where('id', $r->id)->update($set + ['updated_at' => now()]);
            Audit::record($action, before: ['status' => $r->status], after: ['rule' => $r->uuid, 'status' => $set['status'], 'reason' => $reason]);

            return DB::table('commission_rules')->where('id', $r->id)->first();
        });

        return response()->json(['data' => $this->present->rule($r)]);
    }
}
