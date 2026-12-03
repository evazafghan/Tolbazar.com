<?php

use Illuminate\Support\Facades\Route;

/*
 * Laravel's unnamed `throttle:N,M` keys only on the user id (or domain + IP), so every
 * throttled route would share ONE counter per client: browsing the cart or search would use
 * up the 30-per-hour guest-cart allowance. Every throttle must carry its own key prefix.
 */
it('gives every throttled route its own counter', function () {
    $unprefixed = collect(Route::getRoutes()->getRoutes())
        ->flatMap(fn ($r) => collect($r->gatherMiddleware())->map(fn ($m) => [$r->uri(), $m]))
        ->filter(fn ($x) => is_string($x[1]) && preg_match('/^throttle:\d+,\d+$/', $x[1]))
        ->map(fn ($x) => "{$x[0]} {$x[1]}")->unique()->values()->all();
    expect($unprefixed)->toBe([]);

    $prefixes = collect(Route::getRoutes()->getRoutes())
        ->flatMap(fn ($r) => $r->gatherMiddleware())
        ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'throttle:'))
        ->map(fn ($m) => [explode(',', substr($m, 9))[2] ?? '', $m])
        ->unique(fn ($x) => $x[1])
        ->groupBy(0)->filter(fn ($g) => $g->count() > 1)->keys()->all();
    expect($prefixes)->toBe([]); // one prefix per distinct limit
});

it('does not let cart browsing exhaust the guest-cart creation limit', function () {
    $token = $this->postJson('/api/v1/cart')->assertCreated()->json('cart_token');
    foreach (range(1, 35) as $_) {
        $this->getJson('/api/v1/cart', ['X-Cart-Token' => $token])->assertOk();
    }
    $this->postJson('/api/v1/cart')->assertCreated();
});
