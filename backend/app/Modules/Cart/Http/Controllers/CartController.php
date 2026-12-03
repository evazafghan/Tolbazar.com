<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Modules\Cart\Services\CartService;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The shopping cart. Customers use their account cart (bearer token from a customer app);
 * guests create a cart with `POST /cart` and send its token as `X-Cart-Token`.
 * After sign-in, `POST /cart/merge` moves the guest cart into the account.
 */
final class CartController
{
    public function __construct(private readonly CartService $carts) {}

    /**
     * Create a guest cart. The `cart_token` is shown only once; keep it on the device.
     *
     * @unauthenticated
     */
    public function create(Request $request): JsonResponse
    {
        if ($request->user()) {
            return response()->json(['data' => $this->carts->present($this->carts->resolve($request))]);
        }
        [$cart, $token] = $this->carts->createGuest();

        return response()->json(['cart_token' => $token, 'data' => $this->carts->present($cart)], 201);
    }

    /** The cart, grouped by store, with live prices, availability issues and per-store minimum order. */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->carts->present($this->carts->resolve($request, create: false))]);
    }

    /** Set an offer's quantity (`qty` 0 removes it). */
    public function setItem(Request $request, string $offer): JsonResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'between:0,'.CartService::MAX_QTY]]);
        $cart = $this->carts->resolve($request);
        $this->carts->setQty($cart, $offer, (int) $data['qty']);

        return response()->json(['data' => $this->carts->present($cart->refresh())]);
    }

    public function removeItem(Request $request, string $offer): JsonResponse
    {
        $cart = $this->carts->resolve($request);
        $this->carts->setQty($cart, $offer, 0);

        return response()->json(['data' => $this->carts->present($cart->refresh())]);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->carts->resolve($request, create: false);
        $this->carts->clear($cart);

        return response()->json(['data' => $this->carts->present($cart)]);
    }

    /** Signed-in customers: move a guest cart (by its token) into the account cart. */
    public function merge(Request $request): JsonResponse
    {
        if (! $request->user()) {
            throw ProblemException::make(401, 'UNAUTHENTICATED');
        }
        $data = $request->validate(['cart_token' => ['required', 'string', 'max:128']]);
        $guest = $this->carts->guest($data['cart_token']) ?? throw ProblemException::make(404, 'CART_NOT_FOUND');
        $mine = $this->carts->resolve($request);
        $merged = $this->carts->merge($mine, $guest);

        return response()->json(['merged_lines' => $merged, 'data' => $this->carts->present($mine->refresh())]);
    }
}
