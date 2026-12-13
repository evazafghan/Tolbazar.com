<?php

/*
 * The vendor website's order screens (VENDOR_WEB.md §6, part 3) read these responses. A customer orders with the
 * store's own delivery and another order is waiting to be accepted; the store makes the first ready, adds one of its
 * own drivers and gives them the order. Checks the fields the site relies on and, with RECORD_FIXTURES=1, saves them
 * as client fixtures.
 */
it('serves the responses the vendor order screens read', function () {
    [$shop, $customerToken, , $vo] = readyDeliveryOrder('vendor_delivery');
    $h = bearer($shop['token']) + ['Accept-Language' => 'en'];
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}";

    // A second order, still waiting for the store to accept it.
    addToCart($customerToken, $shop['offer'], 2);
    $q = $this->postJson('/api/v1/checkout/quote', [
        'fulfillment' => [['store' => $shop['store']->uuid, 'method' => 'pickup']]], bearer($customerToken))->assertOk()->json('data');
    $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($customerToken) + idem())->assertCreated();

    recordFixture('vendor-orders', $this->getJson("$base/orders", $h)->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.status', 'placed')->assertJsonPath('data.0.allowed_actions', ['accept', 'reject'])
        ->assertJsonPath('data.0.fulfillment_method', 'pickup')->assertJsonPath('data.1.allowed_actions', ['cancel']));
    $this->getJson("$base/orders?status[]=placed", $h)->assertOk()->assertJsonCount(1, 'data');

    // Own delivery: a driver of the store is added and given the ready order.
    $driver = $this->postJson("$base/drivers", ['phone' => '0781000001', 'name' => 'Aziz', 'vehicle_type' => 'motorcycle'], $h)->assertCreated()->json('data');
    $this->getJson("$base/orders/{$vo['uuid']}/delivery", $h)->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.courier', null);
    recordFixture('vendor-order-delivery', $this->postJson("$base/orders/{$vo['uuid']}/delivery/assign", ['driver' => $driver['uuid']], $h)->assertOk()
        ->assertJsonPath('data.mode', 'vendor')->assertJsonPath('data.status', 'assigned')->assertJsonPath('data.courier.uuid', $driver['uuid']));
    recordFixture('vendor-drivers', $this->getJson("$base/drivers", $h)->assertOk()->assertJsonPath('data.0.active_jobs', 1));
    recordFixture('vendor-delivery-jobs', $this->getJson("$base/delivery-jobs", $h)->assertOk()->assertJsonCount(1, 'data'));
    recordFixture('vendor-order', $this->getJson("$base/orders/{$vo['uuid']}", $h)->assertOk()
        ->assertJsonPath('data.status', 'ready')->assertJsonPath('data.delivery_address.landmark', fn ($v) => is_string($v))
        ->assertJsonPath('data.history.0.status', 'placed')->assertJsonPath('data.accept_by', null));
});
