<?php

use App\Modules\Inventory\Models\Inventory;
use App\Modules\Orders\Services\PickupCodes;
use Illuminate\Support\Facades\DB;

/*
 * Acceptance scenario 5: a customer buys from three vendors in one checkout, each store
 * fulfilling its part differently, and every vendor sees only its own sub-order.
 */
it('scenario 5: one checkout across three vendors becomes one order with three vendor orders', function () {
    [$customer, $t] = makeCustomer();
    $address = makeAddress($customer);

    $a = makeShop(price: 120000, stock: 5);                       // vendor delivery, flat fee
    enableVendorDelivery($a['store'], ['flat_fee_amount' => 7000]);
    $b = makeShop(price: 30000, stock: 8);                        // vendor delivery, by distance
    enableVendorDelivery($b['store'], ['fee_mode' => 'by_distance', 'flat_fee_amount' => null, 'base_fee_amount' => 3000, 'per_km_amount' => 1000]);
    $c = makeShop(price: 45000, stock: 3);                        // customer pickup only

    addToCart($t, $a['offer'], 1);
    addToCart($t, $b['offer'], 2);
    addToCart($t, $c['offer'], 3);

    // 1. Quote: each store gets its own fulfilment options and fee from its own rules.
    $quote = $this->postJson('/api/v1/checkout/quote', [
        'address_id' => $address->uuid,
        'fulfillment' => [['store' => $c['store']->uuid, 'method' => 'pickup']],
    ], bearer($t))->assertOk()->json('data');
    expect($quote['placeable'])->toBeTrue()
        ->and($quote['issues'])->toBe([])
        ->and($quote['payment_methods'])->toBe(['cod'])
        ->and($quote['groups'])->toHaveCount(3);
    $groups = collect($quote['groups'])->keyBy('store.uuid');
    expect($groups[$a['store']->uuid]['fulfillment']['method'])->toBe('vendor_delivery')
        ->and($groups[$a['store']->uuid]['delivery_fee']['amount'])->toBe(7000)
        ->and($groups[$b['store']->uuid]['fulfillment']['method'])->toBe('vendor_delivery')
        ->and($groups[$c['store']->uuid]['fulfillment']['method'])->toBe('pickup')
        ->and($groups[$c['store']->uuid]['delivery_fee']['amount'])->toBe(0);
    // by distance: 3000 + 1000 per km × ~1.43 km (rounded up to the minor unit)
    $feeB = $groups[$b['store']->uuid]['delivery_fee']['amount'];
    expect($feeB)->toBeGreaterThan(4300)->toBeLessThan(4600);
    $platform = collect($groups[$a['store']->uuid]['fulfillment']['options'])->firstWhere('method', 'platform_delivery');
    expect($platform['available'])->toBeFalse();
    $total = 120000 + 7000 + 60000 + $feeB + 135000;
    expect($quote['totals']['total']['amount'])->toBe($total);

    // 2. Place it (cash on delivery).
    $order = $this->postJson('/api/v1/orders', ['quote_id' => $quote['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data');
    expect($order['number'])->toMatch('/^TB-\d{6}-[0-9A-Z]{6}$/')
        ->and($order['status'])->toBe('in_progress')
        ->and($order['totals']['total']['amount'])->toBe($total)
        ->and($order['vendor_orders'])->toHaveCount(3)
        ->and($order['address']['landmark'])->toBe('Behind the blue mosque');
    $vos = collect($order['vendor_orders'])->keyBy('store.uuid');
    foreach ($vos as $vo) {
        expect($vo['status'])->toBe('placed')->and($vo['number'])->toStartWith($order['number'].'-');
    }
    expect($vos[$c['store']->uuid]['pickup']['code'])->toMatch('/^\d{6}$/')
        ->and($vos[$a['store']->uuid]['pickup'])->toBeNull()
        ->and($vos[$b['store']->uuid]['items'][0]['qty'])->toBe(2);

    // Stock is held (reserved), not yet sold; the cart is empty.
    expect(Inventory::find($a['offer']->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 5, 'reserved' => 1])
        ->and(Inventory::find($c['offer']->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 3, 'reserved' => 3]);
    $this->getJson('/api/v1/cart', bearer($t))->assertOk()->assertJsonCount(0, 'data.groups');
    expect(DB::table('outbox_events')->where('event', 'orders.vendor_order_placed')->count())->toBe(3)
        ->and(DB::table('outbox_events')->where('event', 'orders.order_placed')->count())->toBe(1);

    // 3. Each vendor sees exactly its own sub-order, never the others'.
    foreach (['a' => $a, 'b' => $b, 'c' => $c] as $key => $shop) {
        $list = $this->getJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders", bearer($shop['token']))->assertOk()->json('data');
        expect($list)->toHaveCount(1)->and($list[0]['uuid'])->toBe($vos[$shop['store']->uuid]['uuid']);
        foreach ($vos as $storeUuid => $vo) {
            if ($storeUuid !== $shop['store']->uuid) {
                $this->getJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}", bearer($shop['token']))->assertNotFound();
                $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}/accept", [], bearer($shop['token']))->assertNotFound();
            }
        }
    }
    // Only the delivering store sees the delivery address.
    $this->getJson("/api/v1/vendor/businesses/{$a['business']->uuid}/orders/{$vos[$a['store']->uuid]['uuid']}", bearer($a['token']))
        ->assertOk()->assertJsonPath('data.delivery_address.recipient_phone', '+93790000001');
    $this->getJson("/api/v1/vendor/businesses/{$c['business']->uuid}/orders/{$vos[$c['store']->uuid]['uuid']}", bearer($c['token']))
        ->assertOk()->assertJsonPath('data.delivery_address', null);

    // 4. A accepts (stock sold), B rejects (stock released), C hands over at the counter.
    $base = fn ($shop) => "/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/".$vos[$shop['store']->uuid]['uuid'];
    $this->postJson($base($a).'/accept', [], bearer($a['token']))->assertOk()
        ->assertJsonPath('data.status', 'accepted')->assertJsonPath('data.allowed_actions', ['preparing', 'ready', 'cancel']);
    expect(Inventory::find($a['offer']->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 4, 'reserved' => 0]);

    $this->postJson($base($b).'/reject', ['reason_code' => 'too_busy'], bearer($b['token']))->assertOk()->assertJsonPath('data.status', 'rejected');
    expect(Inventory::find($b['offer']->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 8, 'reserved' => 0]);

    $this->postJson($base($c).'/accept', [], bearer($c['token']))->assertOk();
    $this->postJson($base($c).'/ready', [], bearer($c['token']))->assertStatus(409)->assertJsonPath('code', 'TRANSITION_NOT_ALLOWED');
    $this->postJson($base($c).'/ready-for-pickup', [], bearer($c['token']))->assertOk()->assertJsonPath('data.status', 'ready_for_pickup');
    $this->postJson($base($c).'/pickup-confirm', ['code' => $vos[$c['store']->uuid]['pickup']['code'] === '000000' ? '111111' : '000000'], bearer($c['token']))
        ->assertStatus(422)->assertJsonPath('code', 'PICKUP_CODE_INVALID');
    $code = $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))->json('data.vendor_orders.2.pickup.code');
    expect($code)->toBe(PickupCodes::for($vos[$c['store']->uuid]['uuid']));
    $this->postJson($base($c).'/pickup-confirm', ['code' => $code], bearer($c['token']))->assertOk()->assertJsonPath('data.status', 'picked_up');

    // 5. The customer's view: parent still in progress (A is being prepared).
    $view = $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))->assertOk()->json('data');
    expect($view['status'])->toBe('in_progress');
    $byStore = collect($view['vendor_orders'])->keyBy('store.uuid');
    expect($byStore[$b['store']->uuid]['cancellation'])->toBe(['by' => 'vendor', 'reason_code' => 'too_busy', 'reason' => null])
        ->and($byStore[$c['store']->uuid]['pickup']['code'])->toBeNull()
        ->and($byStore[$c['store']->uuid]['can_request_return'])->toBeTrue()
        ->and(array_column($byStore[$c['store']->uuid]['history'], 'status'))->toBe(['placed', 'accepted', 'ready_for_pickup', 'picked_up']);

    // 6. After the return window the picked-up order completes and announces it.
    $this->travel(config('tolbazar.orders.return_window_hours') + 1)->hours();
    $this->artisan('orders:complete-due')->assertSuccessful();
    $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))->assertJsonPath('data.vendor_orders.2.status', 'completed');
    expect(DB::table('outbox_events')->where('event', 'orders.vendor_order_completed')->count())->toBe(1);
    $completed = json_decode(DB::table('outbox_events')->where('event', 'orders.vendor_order_completed')->value('payload'), true);
    expect($completed['customer_uuid'])->toBe($customer->uuid)->and($completed['amount'])->toBe(135000);

    $this->getJson('/api/v1/orders', bearer($t))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.vendor_orders.1.status', 'rejected');
})->group('scenario-5');
