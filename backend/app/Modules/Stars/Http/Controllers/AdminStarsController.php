<?php

namespace App\Modules\Stars\Http\Controllers;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Stars\Services\StarLedger;
use App\Modules\Stars\Services\StarsPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stars administration (permission stars.manage, STARS_ENGINE.md §7). Rules, campaigns, reward
 * items and manual awards or deductions are proposed by one admin and approved by another.
 */
final class AdminStarsController
{
    private const BUILT_TRIGGERS = ['registration', 'first_order', 'purchase_amount'];

    public function __construct(
        private readonly StarsPresenter $present,
        private readonly StarLedger $ledger,
        private readonly UserDirectory $users,
    ) {}

    // Rules ----------------------------------------------------------------

    public function rules(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['pending', 'active', 'rejected', 'retired'])]]);
        $rows = DB::table('star_rules')->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($r) => $this->present->rule($r))->all()]);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'trigger' => ['required', Rule::in(self::BUILT_TRIGGERS)],
            'per_amount' => ['required_if:trigger,purchase_amount', 'prohibited_unless:trigger,purchase_amount', 'integer', 'min:1'],
            'stars_per_amount' => ['required_if:trigger,purchase_amount', 'prohibited_unless:trigger,purchase_amount', 'integer', 'between:1,100000'],
            'min_amount' => ['sometimes', 'prohibited_unless:trigger,purchase_amount', 'integer', 'min:0'],
            'stars_fixed' => ['required_unless:trigger,purchase_amount', 'prohibited_if:trigger,purchase_amount', 'integer', 'between:1,100000'],
            'pending_days' => ['sometimes', 'integer', 'between:0,365'],
            'expiry_days' => ['sometimes', 'nullable', 'integer', 'between:1,3650'],
            'per_user_cap' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'period' => ['sometimes', Rule::in(['once', 'day', 'month', 'lifetime'])],
            'priority' => ['sometimes', 'integer', 'between:-1000,1000'],
            'valid_from' => ['sometimes', 'date'],
            'valid_to' => ['sometimes', 'nullable', 'date', 'after:valid_from'],
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $config = $data['trigger'] === 'purchase_amount'
            ? ['per_amount' => (int) $data['per_amount'], 'stars' => (int) $data['stars_per_amount'], 'min_amount' => (int) ($data['min_amount'] ?? 0)]
            : [];
        $from = isset($data['valid_from']) ? now()->parse($data['valid_from']) : now();
        if (isset($data['valid_to']) && now()->parse($data['valid_to'])->lte($from)) {
            throw ValidationException::withMessages(['valid_to' => __('validation.after', ['attribute' => 'valid_to', 'date' => 'valid_from'])]);
        }
        $uuid = (string) Str::uuid7();
        DB::table('star_rules')->insert([
            'uuid' => $uuid, 'trigger' => $data['trigger'], 'config' => json_encode((object) $config), 'stars_fixed' => $data['stars_fixed'] ?? null,
            'pending_days' => $data['pending_days'] ?? 0, 'expiry_days' => $data['expiry_days'] ?? null, 'per_user_cap' => $data['per_user_cap'] ?? null,
            // First-order and sign-up rewards are once per customer by nature.
            'period' => in_array($data['trigger'], ['registration', 'first_order'], true) ? 'once' : ($data['period'] ?? 'lifetime'),
            'priority' => $data['priority'] ?? 0, 'valid_from' => $from, 'valid_to' => $data['valid_to'] ?? null,
            'note' => $data['note'], 'requested_by' => $this->admin($request),
        ]);
        Audit::record('stars.rule_proposed', after: ['rule' => $uuid] + $data);

        return response()->json(['data' => $this->present->rule(DB::table('star_rules')->where('uuid', $uuid)->first())], 201);
    }

    public function approveRule(Request $request, string $rule): JsonResponse
    {
        return $this->decide($request, 'star_rules', $rule, 'pending', fn () => ['status' => 'active', 'approved_by' => $this->admin($request), 'approved_at' => now()],
            'stars.rule_approved', fn ($r) => $this->present->rule($r), secondApprover: true);
    }

    public function rejectRule(Request $request, string $rule): JsonResponse
    {
        return $this->decide($request, 'star_rules', $rule, 'pending', fn () => ['status' => 'rejected'], 'stars.rule_rejected',
            fn ($r) => $this->present->rule($r), withReason: true);
    }

    /** Ends an active rule now. One admin is enough: it can only stop Stars, never add them. */
    public function retireRule(Request $request, string $rule): JsonResponse
    {
        return $this->decide($request, 'star_rules', $rule, 'active', fn (object $r) => [
            'status' => 'retired',
            'valid_to' => DB::raw("GREATEST(clock_timestamp(), valid_from + interval '1 second')"),
        ], 'stars.rule_retired', fn ($r) => $this->present->rule($r), withReason: true);
    }

    // Campaigns ------------------------------------------------------------

    public function campaigns(): JsonResponse
    {
        $rows = DB::table('star_campaigns')->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($c) => $this->presentCampaign($c))->all()]);
    }

    public function storeCampaign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', new TranslatableText(max: 120)],
            'rules' => ['required', 'array', 'min:1', 'max:10'],
            'rules.*' => ['uuid'],
            'multiplier_bps' => ['sometimes', 'integer', 'between:10000,100000'],
            'bonus_stars' => ['sometimes', 'integer', 'between:0,100000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'budget_stars' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);
        if (($data['multiplier_bps'] ?? 10000) === 10000 && ($data['bonus_stars'] ?? 0) === 0) {
            throw ValidationException::withMessages(['multiplier_bps' => __('validation.required', ['attribute' => 'multiplier_bps'])]);
        }
        $ruleIds = DB::table('star_rules')->whereIn('uuid', $data['rules'])->where('trigger', 'purchase_amount')->pluck('id')->all();
        if (count($ruleIds) !== count(array_unique($data['rules']))) {
            throw ValidationException::withMessages(['rules' => __('validation.exists', ['attribute' => 'rules'])]);
        }
        $uuid = (string) Str::uuid7();
        DB::table('star_campaigns')->insert([
            'uuid' => $uuid, 'name' => json_encode($data['name']), 'multiplier_bps' => $data['multiplier_bps'] ?? 10000,
            'bonus_stars' => $data['bonus_stars'] ?? 0, 'rule_ids' => '{'.implode(',', $ruleIds).'}',
            'starts_at' => now()->parse($data['starts_at']), 'ends_at' => now()->parse($data['ends_at']),
            'budget_stars' => $data['budget_stars'] ?? null, 'requested_by' => $this->admin($request),
        ]);
        Audit::record('stars.campaign_proposed', after: ['campaign' => $uuid] + $data);

        return response()->json(['data' => $this->presentCampaign(DB::table('star_campaigns')->where('uuid', $uuid)->first())], 201);
    }

    public function approveCampaign(Request $request, string $campaign): JsonResponse
    {
        return $this->decide($request, 'star_campaigns', $campaign, 'pending', fn () => ['status' => 'active', 'approved_by' => $this->admin($request)],
            'stars.campaign_approved', fn ($c) => $this->presentCampaign($c), secondApprover: true);
    }

    public function rejectCampaign(Request $request, string $campaign): JsonResponse
    {
        return $this->decide($request, 'star_campaigns', $campaign, 'pending', fn () => ['status' => 'rejected'], 'stars.campaign_rejected',
            fn ($c) => $this->presentCampaign($c), withReason: true);
    }

    public function endCampaign(Request $request, string $campaign): JsonResponse
    {
        return $this->decide($request, 'star_campaigns', $campaign, 'active', fn () => ['status' => 'ended'], 'stars.campaign_ended',
            fn ($c) => $this->presentCampaign($c), withReason: true);
    }

    // Reward items ---------------------------------------------------------

    public function rewards(): JsonResponse
    {
        $rows = DB::table('star_reward_items')->orderBy('sort')->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($r) => $this->present->rewardAdmin($r))->all()]);
    }

    public function storeReward(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', new TranslatableText(max: 120)],
            'description' => ['sometimes', 'nullable', new TranslatableText(max: 500)],
            'cost_stars' => ['required', 'integer', 'between:1,10000000'],
            'value_amount' => ['required', 'integer', 'min:100'],
            'min_order_amount' => ['sometimes', 'integer', 'min:0'],
            'valid_days' => ['required', 'integer', 'between:1,365'],
            'stock' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'sort' => ['sometimes', 'integer', 'between:-1000,1000'],
        ]);
        $uuid = (string) Str::uuid7();
        DB::table('star_reward_items')->insert([
            'uuid' => $uuid, 'name' => json_encode($data['name']), 'description' => isset($data['description']) ? json_encode($data['description']) : null,
            'cost_stars' => $data['cost_stars'], 'value_amount' => $data['value_amount'], 'min_order_amount' => $data['min_order_amount'] ?? 0,
            'valid_days' => $data['valid_days'], 'stock' => $data['stock'] ?? null, 'sort' => $data['sort'] ?? 0,
            'requested_by' => $this->admin($request),
        ]);
        Audit::record('stars.reward_proposed', after: ['reward' => $uuid] + $data);

        return response()->json(['data' => $this->present->rewardAdmin(DB::table('star_reward_items')->where('uuid', $uuid)->first())], 201);
    }

    public function approveReward(Request $request, string $reward): JsonResponse
    {
        return $this->decide($request, 'star_reward_items', $reward, 'pending', fn () => ['status' => 'active', 'approved_by' => $this->admin($request)],
            'stars.reward_approved', fn ($r) => $this->present->rewardAdmin($r), secondApprover: true);
    }

    public function rejectReward(Request $request, string $reward): JsonResponse
    {
        return $this->decide($request, 'star_reward_items', $reward, 'pending', fn () => ['status' => 'rejected'], 'stars.reward_rejected',
            fn ($r) => $this->present->rewardAdmin($r), withReason: true);
    }

    /** Takes a reward out of the catalogue. Coupons already issued stay valid. */
    public function retireReward(Request $request, string $reward): JsonResponse
    {
        return $this->decide($request, 'star_reward_items', $reward, 'active', fn () => ['status' => 'retired'], 'stars.reward_retired',
            fn ($r) => $this->present->rewardAdmin($r), withReason: true);
    }

    // Manual awards and deductions (scenario 15) ------------------------------

    public function adjustments(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected'])]]);
        $rows = DB::table('star_adjustments')->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->orderByDesc('id')->limit(200)->get();
        $users = $this->users->findMany($rows->pluck('user_id')->map(fn ($v) => (int) $v)->unique()->values()->all());

        return response()->json(['data' => $rows->map(fn ($a) => $this->present->adjustment($a, $users[(int) $a->user_id]->uuid ?? null))->all()]);
    }

    public function storeAdjustment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer' => ['required', 'uuid'],
            'direction' => ['required', Rule::in(['award', 'deduct'])],
            'stars' => ['required', 'integer', 'between:1,1000000'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $user = $this->users->findByUuid($data['customer']) ?? throw ProblemException::make(404, 'NOT_FOUND');
        $uuid = (string) Str::uuid7();
        DB::table('star_adjustments')->insert([
            'uuid' => $uuid, 'user_id' => $user->id, 'direction' => $data['direction'], 'stars' => $data['stars'],
            'reason' => $data['reason'], 'requested_by' => $this->admin($request),
        ]);
        Audit::record('stars.adjustment_requested', after: ['adjustment' => $uuid] + $data);

        return response()->json(['data' => $this->present->adjustment(DB::table('star_adjustments')->where('uuid', $uuid)->first(), $user->uuid)], 201);
    }

    public function approveAdjustment(Request $request, string $adjustment): JsonResponse
    {
        $admin = $this->admin($request);
        $note = $request->validate(['note' => ['sometimes', 'nullable', 'string', 'max:500']])['note'] ?? null;
        $a = DB::transaction(function () use ($adjustment, $admin, $note) {
            $a = $this->lockRow('star_adjustments', $adjustment, 'pending');
            if ((int) $a->requested_by === $admin) {
                throw ProblemException::make(409, 'SECOND_APPROVER_REQUIRED');
            }
            $attrs = ['source_type' => 'star_adjustment', 'source_uuid' => $a->uuid, 'note' => $a->reason, 'created_by' => $admin];
            if ($a->direction === 'award') {
                // Manual awards are available at once and never expire (STARS_ENGINE.md §7).
                $tx = $this->ledger->credit((int) $a->user_id, 'admin_award', (int) $a->stars, "adjustment:{$a->uuid}", 0, null, $attrs);
            } else {
                $this->ledger->lockWallet((int) $a->user_id);
                $tx = $this->ledger->debit((int) $a->user_id, 'admin_deduction', (int) $a->stars, "adjustment:{$a->uuid}", $attrs);
            }
            DB::table('star_adjustments')->where('id', $a->id)->update([
                'status' => 'approved', 'approved_by' => $admin, 'decided_at' => now(), 'decision_note' => $note, 'transaction_id' => $tx, 'updated_at' => now(),
            ]);
            Audit::record('stars.adjustment_approved', before: ['status' => 'pending'], after: ['adjustment' => $a->uuid, 'stars' => (int) $a->stars, 'direction' => $a->direction]);

            return DB::table('star_adjustments')->where('id', $a->id)->first();
        });

        return response()->json(['data' => $this->present->adjustment($a, $this->users->find((int) $a->user_id)?->uuid)]);
    }

    public function rejectAdjustment(Request $request, string $adjustment): JsonResponse
    {
        $admin = $this->admin($request);
        $note = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']])['note'];
        $a = DB::transaction(function () use ($adjustment, $admin, $note) {
            $a = $this->lockRow('star_adjustments', $adjustment, 'pending');
            DB::table('star_adjustments')->where('id', $a->id)->update([
                'status' => 'rejected', 'approved_by' => $admin === (int) $a->requested_by ? null : $admin, 'decided_at' => now(), 'decision_note' => $note, 'updated_at' => now(),
            ]);
            Audit::record('stars.adjustment_rejected', before: ['status' => 'pending'], after: ['adjustment' => $a->uuid, 'note' => $note]);

            return DB::table('star_adjustments')->where('id', $a->id)->first();
        });

        return response()->json(['data' => $this->present->adjustment($a, $this->users->find((int) $a->user_id)?->uuid)]);
    }

    // Wallets ----------------------------------------------------------------

    public function wallet(string $customer): JsonResponse
    {
        $user = Str::isUuid($customer) ? $this->users->findByUuid($customer) : null;
        if ($user === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        $w = DB::table('customer_star_wallets')->where('user_id', $user->id)->first();
        $tx = DB::table('star_transactions')->where('user_id', $user->id)->orderByDesc('id')->limit(50)->get();

        return response()->json(['data' => [
            'customer' => $user->uuid,
            'wallet' => $this->present->wallet($w, null) + ['frozen_reason' => $w->frozen_reason ?? null],
            'transactions' => $tx->map(fn ($t) => $this->present->transaction($t) + ['note' => $t->note])->all(),
        ]]);
    }

    public function freeze(Request $request, string $customer): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'];

        return $this->setFrozen($request, $customer, true, $reason);
    }

    public function unfreeze(Request $request, string $customer): JsonResponse
    {
        return $this->setFrozen($request, $customer, false, null);
    }

    public function reconciliation(): JsonResponse
    {
        $rows = DB::table('star_reconciliation_issues')->where('status', 'open')->orderByDesc('id')->limit(200)->get();
        $users = $this->users->findMany($rows->pluck('user_id')->map(fn ($v) => (int) $v)->unique()->values()->all());

        return response()->json(['data' => $rows->map(fn ($r) => [
            'customer' => $users[(int) $r->user_id]->uuid ?? null, 'kind' => $r->kind, 'expected' => (int) $r->expected,
            'actual' => (int) $r->actual, 'run_at' => StarsPresenter::date($r->run_at),
        ])->all()]);
    }

    // Helpers ----------------------------------------------------------------

    private function setFrozen(Request $request, string $customer, bool $frozen, ?string $reason): JsonResponse
    {
        $user = Str::isUuid($customer) ? $this->users->findByUuid($customer) : null;
        if ($user === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        DB::transaction(function () use ($user, $frozen, $reason, $request) {
            $before = $this->ledger->lockWallet($user->id);
            DB::table('customer_star_wallets')->where('user_id', $user->id)->update([
                'is_frozen' => $frozen, 'frozen_reason' => $reason, 'frozen_by' => $frozen ? $this->admin($request) : null, 'updated_at' => now(),
            ]);
            Audit::record($frozen ? 'stars.wallet_frozen' : 'stars.wallet_unfrozen', before: ['frozen' => (bool) $before->is_frozen],
                after: ['customer' => $user->uuid, 'frozen' => $frozen, 'reason' => $reason]);
        });

        return $this->wallet($user->uuid);
    }

    private function presentCampaign(object $c): array
    {
        $ids = array_filter(explode(',', trim((string) $c->rule_ids, '{}')));

        return $this->present->campaign($c, DB::table('star_rules')->whereIn('id', $ids)->pluck('uuid')->all());
    }

    /**
     * Moves a pending/active row to its next status. With $secondApprover the deciding admin must
     * differ from the one who proposed it (also a database CHECK).
     */
    private function decide(Request $request, string $table, string $uuid, string $from, callable $change, string $action, callable $present,
        bool $secondApprover = false, bool $withReason = false): JsonResponse
    {
        $reason = $withReason ? $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'] : null;
        $admin = $this->admin($request);
        $row = DB::transaction(function () use ($table, $uuid, $from, $change, $action, $secondApprover, $reason, $admin) {
            $r = $this->lockRow($table, $uuid, $from);
            if ($secondApprover && (int) $r->requested_by === $admin) {
                throw ProblemException::make(409, 'SECOND_APPROVER_REQUIRED');
            }
            $set = $change($r);
            DB::table($table)->where('id', $r->id)->update($set + ['updated_at' => now()]);
            Audit::record($action, before: ['status' => $r->status], after: ['uuid' => $r->uuid, 'status' => $set['status'], 'reason' => $reason]);

            return DB::table($table)->where('id', $r->id)->first();
        });

        return response()->json(['data' => $present($row)]);
    }

    private function lockRow(string $table, string $uuid, string $from): object
    {
        $r = Str::isUuid($uuid) ? DB::table($table)->where('uuid', $uuid)->lockForUpdate()->first() : null;
        if ($r === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        if ($r->status !== $from) {
            throw ProblemException::make(409, 'STARS_STATUS_CONFLICT', ['status' => $r->status]);
        }

        return $r;
    }

    private function admin(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
