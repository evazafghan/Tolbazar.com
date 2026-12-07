<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Delivery\Models\FeeRule;
use App\Modules\Delivery\Services\JobFlow;
use App\Modules\Delivery\Services\JobPresenter;
use App\Modules\Geography\Contracts\DeliveryZones;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\MoneyPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Platform delivery fee rules (delivery.rules) and the dispatch queue (delivery.dispatch). */
final class AdminDeliveryController
{
    public function __construct(private readonly DeliveryZones $zones, private readonly JobPresenter $presenter) {}

    public function rules(): JsonResponse
    {
        return response()->json(['data' => FeeRule::query()->orderByDesc('is_active')->orderBy('id')->get()->map(fn ($r) => $this->rule($r))->all()]);
    }

    /** Rules are never edited in place: deactivate one and create its replacement, so history stays readable. */
    public function storeRule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'zone' => ['sometimes', 'nullable', 'uuid'],
            'base_amount' => ['required', 'integer', 'min:0'],
            'per_km_amount' => ['required', 'integer', 'min:0'],
            'min_amount' => ['sometimes', 'integer', 'min:0'],
            'max_amount' => ['sometimes', 'nullable', 'integer', 'gte:min_amount'],
            'surge_bps' => ['sometimes', 'integer', 'between:0,50000'],
            'platform_commission_bps' => ['required', 'integer', 'between:0,10000'],
            'currency' => ['sometimes', Rule::in(['AFN'])],
            'priority' => ['sometimes', 'integer', 'between:-1000,1000'],
            'valid_from' => ['sometimes', 'date'],
            'valid_to' => ['sometimes', 'nullable', 'date', 'after:valid_from'],
        ]);
        $zoneId = null;
        if (! empty($data['zone'])) {
            $zoneId = $this->zones->findByUuid($data['zone'])?->id
                ?? throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['zone' => ['ZONE_NOT_FOUND']]]);
        }
        $rule = DB::transaction(function () use ($data, $zoneId, $request) {
            $r = FeeRule::query()->create(array_intersect_key($data, array_flip([
                'base_amount', 'per_km_amount', 'min_amount', 'max_amount', 'surge_bps', 'platform_commission_bps', 'currency',
                'priority', 'valid_from', 'valid_to',
            ])) + ['zone_id' => $zoneId, 'created_by' => $request->user()->getAuthIdentifier()]);
            Audit::record('delivery.fee_rule_created', $r, after: $r->refresh()->only(['uuid', 'base_amount', 'per_km_amount', 'min_amount',
                'max_amount', 'surge_bps', 'platform_commission_bps', 'priority']) + ['zone' => $data['zone'] ?? null]);

            return $r;
        });

        return response()->json(['data' => $this->rule($rule)], 201);
    }

    public function deactivateRule(string $rule): JsonResponse
    {
        $r = FeeRule::query()->where('uuid', Str::isUuid($rule) ? $rule : null)->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
        DB::transaction(function () use ($r) {
            $r->forceFill(['is_active' => false])->save();
            Audit::record('delivery.fee_rule_deactivated', $r, before: ['is_active' => true], after: ['is_active' => false]);
        });

        return response()->json(['data' => $this->rule($r->refresh())]);
    }

    /** Escalated platform jobs first, then jobs still being offered. */
    public function queue(Request $request): JsonResponse
    {
        $request->validate(['escalated' => ['sometimes', 'boolean']]);
        $jobs = DeliveryJob::query()->where('mode', 'platform')->where('status', 'offering')
            ->when($request->boolean('escalated'), fn ($q) => $q->whereNotNull('escalated_at'))
            ->orderByRaw('escalated_at IS NULL, created_at')->limit(100)->get();

        return response()->json(['data' => $jobs->map(fn ($j) => $this->presenter->job($j, false))->all()]);
    }

    public function assign(Request $request, string $job, JobFlow $flow): JsonResponse
    {
        $data = $request->validate(['driver' => ['required', 'uuid']]);
        $driver = DB::selectOne('SELECT * FROM drivers WHERE uuid = ?', [$data['driver']])
            ?? throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['driver' => ['DRIVER_NOT_FOUND']]]);
        $j = $flow->adminAssign($job, $driver, (int) $request->user()->getAuthIdentifier());
        Audit::record('delivery.job_assigned_by_admin', $j, after: ['driver' => $driver->uuid]);

        return response()->json(['data' => $this->presenter->job($j, false)]);
    }

    private function rule(FeeRule $r): array
    {
        $zone = $r->zone_id ? $this->zones->find((int) $r->zone_id) : null;

        return [
            'uuid' => $r->uuid,
            'zone' => $zone ? ['uuid' => $zone->uuid, 'name' => $zone->name] : null,
            'base' => MoneyPresenter::present($r->base_amount, $r->currency),
            'per_km' => MoneyPresenter::present($r->per_km_amount, $r->currency),
            'min' => MoneyPresenter::present($r->min_amount, $r->currency),
            'max' => MoneyPresenter::present($r->max_amount, $r->currency),
            'surge_bps' => $r->surge_bps,
            'platform_commission_bps' => $r->platform_commission_bps,
            'priority' => $r->priority,
            'is_active' => $r->is_active,
            'valid_from' => $r->valid_from?->toIso8601ZuluString(),
            'valid_to' => $r->valid_to?->toIso8601ZuluString(),
        ];
    }
}
