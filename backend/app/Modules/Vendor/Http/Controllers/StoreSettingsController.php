<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Vendor\Http\Resources\StoreHoursPresenter;
use App\Modules\Vendor\Models\Store;
use App\Modules\Vendor\Models\StoreHour;
use App\Modules\Vendor\Models\VendorDeliverySetting;
use App\Modules\Vendor\Services\VendorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Opening hours and vendor-run delivery settings of a store. */
final class StoreSettingsController
{
    public function __construct(private readonly VendorAccess $access) {}

    public function hours(Request $request, string $business, string $store): JsonResponse
    {
        [, , $s] = $this->access->store($request, $business, $store, 'stores.view');

        return response()->json(['data' => StoreHoursPresenter::present($s->hours()->get())]);
    }

    /**
     * Replace the weekly schedule. Exactly 7 entries, weekday 0 = Saturday … 6 = Friday.
     * Times are local (Asia/Kabul) HH:MM; closes_at earlier than opens_at means open past midnight.
     */
    public function updateHours(Request $request, string $business, string $store): JsonResponse
    {
        [$b, , $s] = $this->access->store($request, $business, $store, 'stores.manage');
        $data = $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.weekday' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.opens_at' => ['exclude_if:hours.*.is_closed,true', 'required', 'date_format:H:i'],
            'hours.*.closes_at' => ['exclude_if:hours.*.is_closed,true', 'required', 'date_format:H:i', 'different:hours.*.opens_at'],
        ]);

        DB::transaction(function () use ($b, $s, $data) {
            StoreHour::query()->where('store_id', $s->id)->delete();
            foreach ($data['hours'] as $h) {
                $closed = (bool) $h['is_closed'];
                StoreHour::query()->insert([
                    'store_id' => $s->id, 'weekday' => $h['weekday'], 'is_closed' => $closed,
                    'opens_at' => $closed ? null : $h['opens_at'], 'closes_at' => $closed ? null : $h['closes_at'],
                ]);
            }
            Audit::record('vendor.store_hours_updated', $b, after: ['store' => $s->uuid]);
        });

        return response()->json(['data' => StoreHoursPresenter::present($s->hours()->get())]);
    }

    public function deliverySettings(Request $request, string $business, string $store): JsonResponse
    {
        [, , $s] = $this->access->store($request, $business, $store, 'stores.view');

        return response()->json(['data' => $this->present($s->deliverySettings()->first())]);
    }

    /**
     * Configure vendor-run delivery. Amounts are minor units (puls) of AFN.
     *   flat        → flat_fee_amount
     *   by_distance → base_fee_amount + per_km_amount × km
     * free_over_amount (optional): delivery is free when the order subtotal reaches it.
     */
    public function updateDeliverySettings(Request $request, string $business, string $store): JsonResponse
    {
        [$b, , $s] = $this->access->store($request, $business, $store, 'stores.manage');
        $maxMoney = 'max:100000000000';
        $data = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'fee_mode' => ['required', Rule::in(['flat', 'by_distance'])],
            'flat_fee_amount' => ['required_if:fee_mode,flat', 'nullable', 'integer', 'min:0', $maxMoney],
            'base_fee_amount' => ['required_if:fee_mode,by_distance', 'nullable', 'integer', 'min:0', $maxMoney],
            'per_km_amount' => ['required_if:fee_mode,by_distance', 'nullable', 'integer', 'min:0', $maxMoney],
            'free_over_amount' => ['sometimes', 'nullable', 'integer', 'min:1', $maxMoney],
            'max_distance_km' => ['required', 'numeric', 'gt:0', 'max:200'],
            'delivery_time_min' => ['required', 'integer', 'between:1,10080'],
            'delivery_time_max' => ['required', 'integer', 'between:1,10080', 'gte:delivery_time_min'],
        ]);
        if ($s->status === 'closed') {
            throw ProblemException::make(409, 'STORE_CLOSED');
        }

        $setting = DB::transaction(function () use ($b, $s, $data) {
            $setting = VendorDeliverySetting::query()->where('store_id', $s->id)->first() ?? new VendorDeliverySetting;
            $before = $setting->exists ? $setting->only(array_keys($data)) : [];
            $setting->forceFill([
                'store_id' => $s->id,
                'is_enabled' => $data['is_enabled'],
                'fee_mode' => $data['fee_mode'],
                'flat_fee_amount' => $data['fee_mode'] === 'flat' ? $data['flat_fee_amount'] : null,
                'base_fee_amount' => $data['fee_mode'] === 'by_distance' ? $data['base_fee_amount'] : null,
                'per_km_amount' => $data['fee_mode'] === 'by_distance' ? $data['per_km_amount'] : null,
                'free_over_amount' => $data['free_over_amount'] ?? null,
                'max_distance_km' => $data['max_distance_km'],
                'delivery_time_min' => $data['delivery_time_min'],
                'delivery_time_max' => $data['delivery_time_max'],
            ])->save();
            Audit::record('vendor.delivery_settings_updated', $b, ['store' => $s->uuid] + $before, $setting->only(array_keys($data)));

            return $setting;
        });

        return response()->json(['data' => $this->present($setting->refresh())]);
    }

    private function present(?VendorDeliverySetting $v): array
    {
        if ($v === null) {
            return ['is_enabled' => false];
        }

        return [
            'is_enabled' => $v->is_enabled,
            'fee_mode' => $v->fee_mode,
            'flat_fee' => MoneyPresenter::present($v->flat_fee_amount, $v->currency),
            'base_fee' => MoneyPresenter::present($v->base_fee_amount, $v->currency),
            'per_km' => MoneyPresenter::present($v->per_km_amount, $v->currency),
            'free_over' => MoneyPresenter::present($v->free_over_amount, $v->currency),
            'max_distance_km' => (float) $v->max_distance_km,
            'delivery_time_min' => $v->delivery_time_min,
            'delivery_time_max' => $v->delivery_time_max,
        ];
    }
}
