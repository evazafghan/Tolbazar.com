<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Delivery\Services\Couriers;
use App\Modules\Delivery\Services\JobFlow;
use App\Modules\Delivery\Services\JobPresenter;
use App\Modules\Delivery\Services\Locations;
use App\Modules\Finance\Contracts\CourierBalances;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The Driver app (token ability driver:*). Platform drivers and vendor drivers both use it;
 * offers, availability and earnings are for platform drivers only (403 PLATFORM_DRIVER_ONLY).
 */
final class DriverAppController
{
    public function __construct(
        private readonly Couriers $couriers,
        private readonly JobFlow $flow,
        private readonly JobPresenter $presenter,
        private readonly GeoDirectory $geo,
        private readonly VendorTenancy $tenancy,
        private readonly CourierBalances $balances,
    ) {}

    public function me(Request $request): JsonResponse
    {
        $c = $this->couriers->fromRequest($request);
        $d = $c->driver;

        return response()->json(['data' => [
            'platform' => $d ? [
                'uuid' => $d->uuid, 'status' => $d->status, 'availability' => $d->availability, 'vehicle_type' => $d->vehicle_type,
                'province' => $this->geo->provinceById((int) $d->province_id)?->toPublicArray(),
                'max_concurrent_jobs' => (int) $d->max_concurrent_jobs,
            ] : null,
            'vendor' => array_map(function ($v) {
                $b = $this->tenancy->businessSummary((int) $v->business_id);

                return ['uuid' => $v->uuid, 'name' => $v->name, 'vehicle_type' => $v->vehicle_type,
                    'business' => $b ? ['uuid' => $b['uuid'], 'display_name' => $b['display_name']] : null];
            }, $c->vendorDrivers),
        ]]);
    }

    /** Go online (receive offers) or offline. Online needs a recent position. */
    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate(['online' => ['required', 'boolean']]);
        $d = $this->couriers->platform($request);
        $online = (bool) $data['online'];
        if ($online && ($d->last_location_at === null
            || now()->diffInSeconds($d->last_location_at, true) > (int) config('tolbazar.delivery.location_fresh_seconds'))) {
            throw ProblemException::make(409, 'LOCATION_REQUIRED');
        }
        DB::update('UPDATE drivers SET availability = ?, updated_at = now() WHERE id = ?', [$online ? 'online' : 'offline', $d->id]);

        return response()->json(['data' => ['availability' => $online ? 'online' : 'offline']]);
    }

    public function locations(Request $request, Locations $locations): JsonResponse
    {
        $max = (int) config('tolbazar.delivery.max_locations_per_upload');
        $data = $request->validate([
            'points' => ['required', 'array', 'min:1', 'max:'.$max],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'points.*.accuracy_m' => ['sometimes', 'nullable', 'integer', 'between:0,100000'],
            'points.*.recorded_at' => ['required', 'date', 'after:-1 day', 'before:+2 minutes'],
        ]);

        return response()->json(['data' => ['accepted' => $locations->record($this->couriers->fromRequest($request), $data['points'])]], 202);
    }

    public function offers(Request $request): JsonResponse
    {
        $d = $this->couriers->platform($request);
        $rows = DB::select("SELECT o.* FROM delivery_offers o JOIN delivery_jobs j ON j.id = o.delivery_job_id
                             WHERE o.driver_id = ? AND o.response = 'pending' AND o.expires_at > ? AND j.status = 'offering'
                             ORDER BY o.expires_at", [$d->id, now()->utc()->format('Y-m-d H:i:s.uP')]);
        $jobs = DeliveryJob::query()->whereIn('id', array_map(fn ($o) => $o->delivery_job_id, $rows))->get()->keyBy('id');

        return response()->json(['data' => array_map(fn ($o) => $this->presenter->offer($o, $jobs[$o->delivery_job_id]), $rows)]);
    }

    public function accept(Request $request, string $offer): JsonResponse
    {
        $job = $this->flow->accept($this->couriers->platform($request), $offer);

        return response()->json(['data' => $this->presenter->job($job)]);
    }

    public function reject(Request $request, string $offer): JsonResponse
    {
        $this->flow->reject($this->couriers->platform($request), $offer);

        return response()->json(null, 204);
    }

    /** My jobs: active by default, `?status=ended` for the last 50 finished ones. */
    public function jobs(Request $request): JsonResponse
    {
        $request->validate(['status' => ['sometimes', Rule::in(['active', 'ended'])]]);
        [$mine, $bind] = $this->couriers->fromRequest($request)->assignmentClause();
        $active = $request->input('status', 'active') === 'active';
        $ids = DB::select("SELECT DISTINCT ON (a.delivery_job_id) a.delivery_job_id AS id, a.assigned_at FROM delivery_assignments a
                            WHERE $mine AND ".($active ? "a.status = 'active'" : "a.status <> 'active'").'
                            ORDER BY a.delivery_job_id, a.id DESC', $bind);
        $jobs = DeliveryJob::query()->whereIn('id', array_map(fn ($r) => $r->id, $ids))
            ->orderByDesc('id')->limit($active ? 100 : 50)->get();

        return response()->json(['data' => $jobs->map(fn ($j) => $this->presenter->job($j))->all()]);
    }

    public function show(Request $request, string $job): JsonResponse
    {
        return response()->json(['data' => $this->presenter->job($this->mine($request, $job))]);
    }

    public function arrivedPickup(Request $request, string $job): JsonResponse
    {
        return $this->respond($this->flow->arrivedPickup($this->couriers->fromRequest($request), $job));
    }

    public function pickedUp(Request $request, string $job): JsonResponse
    {
        return $this->respond($this->flow->pickedUp($this->couriers->fromRequest($request), $job));
    }

    public function arrivedDropoff(Request $request, string $job): JsonResponse
    {
        return $this->respond($this->flow->arrivedDropoff($this->couriers->fromRequest($request), $job));
    }

    public function deliver(Request $request, string $job): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);

        return $this->respond($this->flow->deliver($this->couriers->fromRequest($request), $job, $data['code']));
    }

    public function fail(Request $request, string $job): JsonResponse
    {
        $data = $request->validate([
            'reason_code' => ['required', Rule::in(JobFlow::FAIL_REASONS)],
            'note' => ['required_if:reason_code,other', 'nullable', 'string', 'max:300'],
        ]);

        return $this->respond($this->flow->fail($this->couriers->fromRequest($request), $job, $data['reason_code'], $data['note'] ?? null));
    }

    public function release(Request $request, string $job): JsonResponse
    {
        return $this->respond($this->flow->release($this->couriers->fromRequest($request), $job));
    }

    /** Pending earnings (paid out with the ledger from Phase 9). */
    public function earnings(Request $request): JsonResponse
    {
        $d = $this->couriers->platform($request, approved: false);
        $rows = DB::select('SELECT e.*, j.uuid AS job_uuid, j.deliverable_uuid FROM driver_earnings e JOIN delivery_jobs j ON j.id = e.delivery_job_id
                             WHERE e.driver_id = ? ORDER BY e.id DESC LIMIT 100', [$d->id]);
        $totals = DB::select('SELECT status, currency, sum(net_amount)::bigint AS net, sum(cod_collected)::bigint AS cod, count(*) AS jobs
                                FROM driver_earnings WHERE driver_id = ? GROUP BY status, currency', [$d->id]);

        // What TolBazar owes the driver and the cash they still hold, from the ledger (FINANCE_ENGINE.md §7).
        $balance = $this->balances->forDriver($d->id);

        return response()->json([
            'data' => array_map(fn ($e) => [
                'job_uuid' => $e->job_uuid, 'status' => $e->status,
                'gross' => MoneyPresenter::present((int) $e->gross_amount, $e->currency),
                'commission' => MoneyPresenter::present((int) $e->commission_amount, $e->currency),
                'net' => MoneyPresenter::present((int) $e->net_amount, $e->currency),
                'cash_collected' => MoneyPresenter::present((int) $e->cod_collected, $e->currency),
                'created_at' => CarbonImmutable::parse($e->created_at)->utc()->toIso8601ZuluString(),
            ], $rows),
            'meta' => ['totals' => array_map(fn ($t) => [
                'status' => $t->status, 'jobs' => (int) $t->jobs,
                'net' => MoneyPresenter::present((int) $t->net, $t->currency),
                'cash_collected' => MoneyPresenter::present((int) $t->cod, $t->currency),
            ], $totals),
                'balance' => [
                    'owed' => MoneyPresenter::present($balance['owed'], $balance['currency']),
                    'cash_held' => MoneyPresenter::present($balance['cash_held'], $balance['currency']),
                ]],
        ]);
    }

    private function mine(Request $request, string $uuid): DeliveryJob
    {
        [$mine, $bind] = $this->couriers->fromRequest($request)->assignmentClause();
        $job = DeliveryJob::query()->where('uuid', Str::isUuid($uuid) ? $uuid : null)
            ->whereRaw("EXISTS (SELECT 1 FROM delivery_assignments a WHERE a.delivery_job_id = delivery_jobs.id AND $mine)", $bind)->first();

        return $job ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function respond(DeliveryJob $job): JsonResponse
    {
        return response()->json(['data' => $this->presenter->job($job)]);
    }
}
