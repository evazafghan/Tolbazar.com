<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Modules\Delivery\Models\DeliveryJob;
use App\Modules\Delivery\Services\DeliveryJobs;
use App\Modules\Delivery\Services\JobPresenter;
use App\Modules\Orders\Contracts\VendorOrderFulfilment;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Customer: where is my delivery? (polled about every 15 s; DELIVERY_ENGINE.md §7). */
final class TrackingController
{
    public function show(Request $request, string $order, string $vendorOrder, VendorOrderFulfilment $orders, DeliveryJobs $jobs, JobPresenter $presenter): JsonResponse
    {
        $o = Str::isUuid($order) && Str::isUuid($vendorOrder)
            ? $orders->ownedBy($order, $vendorOrder, (int) $request->user()->getAuthIdentifier()) : null;
        if ($o === null || DeliveryJobs::modeFor($o->method) === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        $job = $jobs->liveFor($o->id)
            ?? DeliveryJob::query()->where('deliverable_type', 'vendor_order')->where('deliverable_id', $o->id)->orderByDesc('id')->first();

        return response()->json(['data' => $presenter->tracking($job, $o->uuid, $o->status)])->header('Cache-Control', 'private, no-store');
    }
}
