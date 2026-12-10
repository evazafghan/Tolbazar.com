<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Services\CheckoutService;
use App\Modules\Vendor\Contracts\FulfillmentOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

final class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    /**
     * Quote the signed-in customer's cart: live prices, per-store fulfilment options and fees,
     * minimum orders, totals. Returns a `quote_id` to place the order with (valid for
     * `tolbazar.orders.quote_ttl_minutes`). `placeable: false` comes with `issues` to fix first.
     */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => ['sometimes', 'nullable', 'uuid'],
            'fulfillment' => ['sometimes', 'array', 'max:100'],
            'fulfillment.*.store' => ['required', 'uuid'],
            'fulfillment.*.method' => ['required', Rule::in(FulfillmentOption::METHODS)],
            // One Stars coupon (STARS_ENGINE.md §5).
            'coupon' => ['sometimes', 'nullable', 'uuid'],
        ]);
        $choices = [];
        foreach ($data['fulfillment'] ?? [] as $f) {
            $choices[$f['store']] = $f['method'];
        }

        return response()->json(['data' => $this->checkout->quote(
            (int) $request->user()->getAuthIdentifier(), $data['address_id'] ?? null, $choices, $data['coupon'] ?? null,
        )]);
    }
}
