<?php

use App\Modules\Inventory\Models\Inventory;
use App\Modules\Orders\Services\PickupCodes;
use Illuminate\Support\Facades\DB;

/** Places a one-store order and returns [customer token, order json, shop, vendor-order base URL]. */
function placeOne(array $shopArgs = [], int $qty = 2, ?string $method = null): array
{
    [$u, $t] = makeCustomer();
    $shop = makeShop(...$shopArgs);
    $body = [];
    if ($method === 'vendor_delivery') {
        enableVendorDelivery($shop['store']);
        $body = ['address_id' => makeAddress($u)->uuid, 'fulfillment' => [['store' => $shop['store']->uuid, 'method' => 'vendor_delivery']]];
    }
    addToCart($t, $shop['offer'], $qty);
    $q = test()->postJson('/api/v1/checkout/quote', $body, bearer($t))->assertOk()->json('data');
    $order = test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated()->json('data');
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$order['vendor_orders'][0]['uuid']}";

    return [$t, $order, $shop, $base];
}

function stockOf($offer): array
{
    return Inventory::find($offer->id)->only(['on_hand', 'reserved']);
}

it('lets the customer cancel until the store accepts, releasing the stock', function () {
    [$t, $order, $shop, $base] = placeOne(['stock' => 5]);
    $vo = $order['vendor_orders'][0]['uuid'];
    $cancel = "/api/v1/orders/{$order['uuid']}/vendor-orders/{$vo}/cancel";
    expect(stockOf($shop['offer']))->toBe(['on_hand' => 5, 'reserved' => 2]);

    $this->postJson($cancel, ['reason_code' => 'changed_mind'], bearer($t))->assertOk()
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.vendor_orders.0.status', 'cancelled')
        ->assertJsonPath('data.vendor_orders.0.cancellation.by', 'customer');
    expect(stockOf($shop['offer']))->toBe(['on_hand' => 5, 'reserved' => 0]);
    $this->postJson($base.'/accept', [], bearer($shop['token']))->assertStatus(409)->assertJsonPath('code', 'TRANSITION_NOT_ALLOWED');

    [$t2, $order2, $shop2, $base2] = placeOne();
    $this->postJson($base2.'/accept', [], bearer($shop2['token']))->assertOk();
    $this->postJson("/api/v1/orders/{$order2['uuid']}/vendor-orders/{$order2['vendor_orders'][0]['uuid']}/cancel", ['reason_code' => 'changed_mind'], bearer($t2))
        ->assertStatus(409)->assertJsonPath('code', 'CANCEL_NOT_ALLOWED');
});

it('cancels orders the store does not accept in time', function () {
    [$t, $order, $shop, $base] = placeOne(['stock' => 4], qty: 3);
    $this->travel(config('tolbazar.orders.accept_timeout_minutes') - 1)->minutes();
    $this->artisan('orders:expire-unaccepted')->assertSuccessful();
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))->assertJsonPath('data.vendor_orders.0.status', 'placed');

    $this->travel(2)->minutes();
    $this->artisan('orders:expire-unaccepted')->assertSuccessful();
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.vendor_orders.0.cancellation.by', 'system')
        ->assertJsonPath('data.vendor_orders.0.cancellation.reason_code', 'ACCEPT_TIMEOUT');
    expect(stockOf($shop['offer']))->toBe(['on_hand' => 4, 'reserved' => 0]);
    $this->postJson($base.'/accept', [], bearer($shop['token']))->assertStatus(409);
});

it('refuses to accept when the stock hold has already expired', function () {
    [, , $shop, $base] = placeOne();
    $this->travel(config('tolbazar.orders.accept_timeout_minutes') + 11)->minutes();
    $this->artisan('inventory:expire-reservations')->assertSuccessful();
    $this->postJson($base.'/accept', [], bearer($shop['token']))->assertStatus(409)->assertJsonPath('code', 'ORDER_EXPIRED');
});

it('runs the vendor delivery path to ready; a vendor cancellation afterwards restocks', function () {
    [$t, $order, $shop, $base] = placeOne(['stock' => 6], qty: 2, method: 'vendor_delivery');
    $h = bearer($shop['token']);
    $this->postJson($base.'/ready-for-pickup', [], $h)->assertStatus(409);
    $this->postJson($base.'/accept', [], $h)->assertOk();
    expect(stockOf($shop['offer']))->toBe(['on_hand' => 4, 'reserved' => 0]);
    $this->postJson($base.'/preparing', [], $h)->assertOk()->assertJsonPath('data.status', 'preparing');
    $this->postJson($base.'/ready', [], $h)->assertOk()->assertJsonPath('data.status', 'ready')->assertJsonPath('data.allowed_actions', ['cancel']);

    // Staff can fulfil but not cancel an accepted order.
    [, , $staffToken] = addMember($shop['business'], 'staff');
    $this->postJson($base.'/cancel', ['reason_code' => 'out_of_stock', 'reason' => 'Broken in storage'], bearer($staffToken))
        ->assertForbidden()->assertJsonPath('code', 'VENDOR_ROLE_FORBIDDEN');
    $this->postJson($base.'/cancel', ['reason_code' => 'out_of_stock'], $h)->assertStatus(422);
    $this->postJson($base.'/cancel', ['reason_code' => 'out_of_stock', 'reason' => 'Broken in storage'], $h)
        ->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect(stockOf($shop['offer']))->toBe(['on_hand' => 6, 'reserved' => 0])
        ->and(DB::table('inventory_movements')->where('type', 'return')->sum('qty'))->toBe(2);

    $history = $this->getJson($base, $h)->json('data.history');
    expect(array_column($history, 'status'))->toBe(['placed', 'accepted', 'preparing', 'ready', 'cancelled'])
        ->and(end($history)['reason'])->toBe('Broken in storage');
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))->assertJsonPath('data.status', 'cancelled');
});

it('handles a return: request within the window, vendor accepts, a refund is requested', function () {
    [$t, $order, $shop, $base] = placeOne(['price' => 20000, 'stock' => 5], qty: 2);
    $h = bearer($shop['token']);
    $voUuid = $order['vendor_orders'][0]['uuid'];
    $return = "/api/v1/orders/{$order['uuid']}/vendor-orders/{$voUuid}/return";

    $this->postJson($return, ['reason' => 'Not as described'], bearer($t))->assertStatus(409)->assertJsonPath('code', 'RETURN_NOT_ALLOWED');
    $this->postJson($base.'/accept', [], $h)->assertOk();
    $this->postJson($base.'/ready-for-pickup', [], $h)->assertOk();
    $this->postJson($base.'/pickup-confirm', ['code' => PickupCodes::for($voUuid)], $h)->assertOk();

    $this->postJson($return, ['reason' => 'Screen is cracked'], bearer($t))->assertOk()
        ->assertJsonPath('data.vendor_orders.0.status', 'return_requested');
    $this->postJson($base.'/reject-return', ['reason' => 'Damage caused after pickup'], $h)->assertOk()->assertJsonPath('data.status', 'picked_up');
    $this->postJson($return, ['reason' => 'Screen is cracked'], bearer($t))->assertOk();

    $this->postJson($base.'/accept-return', ['restock' => true], $h)->assertOk()
        ->assertJsonPath('data.status', 'returned')
        ->assertJsonPath('data.refunds.0.amount.amount', 40000)
        ->assertJsonPath('data.refunds.0.method', 'cash')
        ->assertJsonPath('data.refunds.0.status', 'requested');
    expect(stockOf($shop['offer']))->toBe(['on_hand' => 5, 'reserved' => 0])
        ->and(DB::table('refunds')->value('reason'))->toBe('Screen is cracked');
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))
        ->assertJsonPath('data.vendor_orders.0.refunds.0.status', 'requested')
        ->assertJsonPath('data.status', 'cancelled');
});

it('closes the return window and completes the order', function () {
    [$t, $order, $shop, $base] = placeOne();
    $voUuid = $order['vendor_orders'][0]['uuid'];
    $h = bearer($shop['token']);
    $this->postJson($base.'/accept', [], $h)->assertOk();
    $this->postJson($base.'/ready-for-pickup', [], $h)->assertOk();
    $this->postJson($base.'/pickup-confirm', ['code' => PickupCodes::for($voUuid)], $h)->assertOk();

    $this->travel(config('tolbazar.orders.return_window_hours') + 1)->hours();
    $this->postJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$voUuid}/return", ['reason' => 'Changed my mind'], bearer($t))
        ->assertStatus(409)->assertJsonPath('code', 'RETURN_WINDOW_CLOSED');
    $this->artisan('orders:complete-due')->assertSuccessful();
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.vendor_orders.0.can_request_return', false);
});

it('locks the pickup code after too many wrong attempts', function () {
    [, $order, $shop, $base] = placeOne();
    $h = bearer($shop['token']);
    $this->postJson($base.'/accept', [], $h)->assertOk();
    $this->postJson($base.'/ready-for-pickup', [], $h)->assertOk();
    $right = PickupCodes::for($order['vendor_orders'][0]['uuid']);
    $wrong = $right === '123456' ? '654321' : '123456';
    for ($i = 0; $i < config('tolbazar.orders.pickup_code_attempts'); $i++) {
        $this->postJson($base.'/pickup-confirm', ['code' => $wrong], $h)->assertStatus(422);
    }
    $this->postJson($base.'/pickup-confirm', ['code' => $right], $h)->assertStatus(429)->assertJsonPath('code', 'PICKUP_CODE_LOCKED');
});

it('scenario 22: orders are only visible to their customer and their store', function () {
    [$t, $order, $shop, $base] = placeOne();
    [, $other] = makeCustomer();
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($other))->assertNotFound();
    $this->getJson('/api/v1/orders', bearer($other))->assertOk()->assertJsonCount(0, 'data');
    $this->postJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$order['vendor_orders'][0]['uuid']}/cancel", ['reason_code' => 'other'], bearer($other))
        ->assertNotFound();
    $this->getJson("/api/v1/orders/{$order['uuid']}")->assertUnauthorized();

    // Another business, even an owner of one, gets 404 — including through its own business path.
    $otherShop = makeShop();
    $this->getJson($base, bearer($otherShop['token']))->assertNotFound();
    $this->getJson("/api/v1/vendor/businesses/{$otherShop['business']->uuid}/orders/{$order['vendor_orders'][0]['uuid']}", bearer($otherShop['token']))
        ->assertNotFound();
    $this->getJson("/api/v1/vendor/businesses/{$otherShop['business']->uuid}/orders", bearer($otherShop['token']))->assertOk()->assertJsonCount(0, 'data');
    // A customer token cannot use vendor routes, and staff can see and fulfil their own store's orders.
    $this->getJson($base, bearer($t))->assertForbidden()->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');
    [, , $staff] = addMember($shop['business'], 'staff');
    $this->getJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders?status[]=placed", bearer($staff))->assertOk()->assertJsonCount(1, 'data');
    $this->postJson($base.'/accept', [], bearer($staff))->assertOk();
})->group('scenario-22');
