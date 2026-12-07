<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Delivery\Models\VendorDriver;
use App\Modules\Delivery\Services\DeliveryJobs;
use App\Modules\Delivery\Services\JobFlow;
use App\Modules\Delivery\Services\JobPresenter;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Orders\Contracts\DeliverableOrder;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Validation\AfghanMobile;
use App\Modules\Vendor\Contracts\TenantBusiness;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A business's own drivers and its delivery jobs (DELIVERY_ENGINE.md §5). Everything is scoped to
 * the caller's business: another business's driver, order or job is 404 (CLAUDE.md rule 8).
 */
final class VendorDeliveryController
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly VendorOrderFulfilment $orders,
        private readonly JobPresenter $presenter,
        private readonly UserDirectory $users,
    ) {}

    public function drivers(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'orders.fulfil');
        $rows = VendorDriver::query()->where('business_id', $b->id)->orderBy('status')->orderBy('name')->get();

        return response()->json(['data' => $rows->map(fn ($d) => $this->driver($d))->all()]);
    }

    /** Add a driver by mobile number; a new number gets an unverified account that is verified at first sign-in. */
    public function addDriver(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'delivery.drivers.manage');
        $data = $request->validate([
            'phone' => ['required', 'string', new AfghanMobile],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'vehicle_type' => ['required', Rule::in(DriverApplicationController::VEHICLES)],
        ]);
        $user = $this->users->findOrCreateByPhone($data['phone']);
        $d = DB::transaction(function () use ($b, $user, $data, $request) {
            $d = VendorDriver::query()->where('business_id', $b->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($d !== null && $d->status === 'active') {
                throw ProblemException::make(409, 'DRIVER_ALREADY_ADDED');
            }
            $d ??= new VendorDriver(['business_id' => $b->id, 'user_id' => $user->id, 'created_by' => $request->user()->getAuthIdentifier()]);
            $d->forceFill(['name' => $data['name'], 'vehicle_type' => $data['vehicle_type'], 'status' => 'active'])->save();
            Audit::record('delivery.vendor_driver_added', $d, after: ['business' => $b->uuid, 'user' => $user->uuid]);

            return $d->refresh();
        });

        return response()->json(['data' => $this->driver($d)], 201);
    }

    public function updateDriver(Request $request, string $business, string $driver): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'delivery.drivers.manage');
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'vehicle_type' => ['sometimes', Rule::in(DriverApplicationController::VEHICLES)],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);
        $d = $this->findDriver($b, $driver);
        DB::transaction(function () use ($d, $data, $b) {
            if (($data['status'] ?? null) === 'inactive' && DB::table('delivery_assignments')->where('vendor_driver_id', $d->id)->where('status', 'active')->exists()) {
                throw ProblemException::make(409, 'DRIVER_HAS_ACTIVE_JOB');
            }
            $before = $d->only(array_keys($data));
            $d->forceFill($data)->save();
            Audit::record('delivery.vendor_driver_updated', $d, before: $before, after: $data + ['business' => $b->uuid]);
        });

        return response()->json(['data' => $this->driver($d->refresh())]);
    }

    /** The business's delivery jobs (both modes), newest first. */
    public function jobs(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'orders.view');
        $request->validate(['status' => ['sometimes', 'array'], 'status.*' => [Rule::in(['pending', 'offering', 'assigned', 'picked_up', 'delivered', 'failed', 'cancelled'])]]);
        $jobs = DeliveryJob::query()->where('business_id', $b->id)
            ->when($request->filled('status'), fn ($q) => $q->whereIn('status', (array) $request->input('status')))
            ->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $jobs->map(fn ($j) => $this->presenter->job($j, false))->all()]);
    }

    public function orderDelivery(Request $request, string $business, string $vendorOrder, DeliveryJobs $jobs): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'orders.view');
        $o = $this->order($b, $vendorOrder);
        $job = $jobs->liveFor($o->id) ?? DeliveryJob::query()->where('deliverable_type', 'vendor_order')->where('deliverable_id', $o->id)->orderByDesc('id')->first();

        return response()->json(['data' => $job ? $this->presenter->job($job, false) : null]);
    }

    /** Vendor delivery: give the ready order to one of the business's active drivers (or reassign before pickup). */
    public function assign(Request $request, string $business, string $vendorOrder, DeliveryJobs $jobs, JobFlow $flow): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'orders.fulfil');
        $data = $request->validate(['driver' => ['required', 'string']]);
        $o = $this->order($b, $vendorOrder);
        $driver = $this->findDriver($b, $data['driver']);
        if ($o->method !== 'vendor_delivery') {
            throw ProblemException::make(409, 'NOT_VENDOR_DELIVERY');
        }
        $job = DB::transaction(fn () => $jobs->open($o, 'vendor', (int) $request->user()->getAuthIdentifier()) ?? $jobs->liveFor($o->id))
            ?? throw ProblemException::make(409, 'ORDER_NOT_READY', ['status' => $o->status]);
        $job = $flow->vendorAssign($job, $driver, (int) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->presenter->job($job, false)]);
    }

    /** Platform delivery: after a failed delivery the store asks for a courier again. */
    public function redispatch(Request $request, string $business, string $vendorOrder, DeliveryJobs $jobs): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'orders.fulfil');
        $o = $this->order($b, $vendorOrder);
        if ($o->method !== 'platform_delivery') {
            throw ProblemException::make(409, 'NOT_PLATFORM_DELIVERY');
        }
        $job = DB::transaction(fn () => $jobs->open($o, 'vendor', (int) $request->user()->getAuthIdentifier()))
            ?? throw ProblemException::make(409, 'ORDER_NOT_READY', ['status' => $o->status]);

        return response()->json(['data' => $this->presenter->job($job, false)], 201);
    }

    private function order(TenantBusiness $b, string $uuid): DeliverableOrder
    {
        $o = Str::isUuid($uuid) ? $this->orders->findByUuid($uuid) : null;
        if ($o === null || $o->businessId !== $b->id) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }

        return $o;
    }

    private function findDriver(TenantBusiness $b, string $uuid): VendorDriver
    {
        return VendorDriver::query()->where('business_id', $b->id)->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function driver(VendorDriver $d): array
    {
        $phone = $this->users->find((int) $d->user_id)?->phone;

        return [
            'uuid' => $d->uuid, 'name' => $d->name, 'phone' => $phone, 'vehicle_type' => $d->vehicle_type, 'status' => $d->status,
            'last_location_at' => $d->last_location_at?->toIso8601ZuluString(),
            'active_jobs' => DB::table('delivery_assignments')->where('vendor_driver_id', $d->id)->where('status', 'active')->count(),
        ];
    }
}
