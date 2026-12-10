<?php

use App\Modules\Delivery\Services\DeliveryCodes;
use App\Modules\Identity\Models\User;
use App\Modules\Orders\Services\PickupCodes;
use Illuminate\Support\Facades\DB;

/*
 * Acceptance scenarios 6 (each vendor uses a different fulfilment method), 7 (an independent
 * driver receives an eligible job) and 9 (customer pickup completes). DELIVERY_ENGINE.md.
 */

it('scenario 6: three stores, three ways — TolBazar driver, the store\'s own driver, customer pickup', function () {
    $zone = kabulZone();
    $rule = deliveryFeeRule($zone);
    [$customer, $t] = makeCustomer();
    $address = makeAddress($customer);

    $p = makeShop(price: 80000, storeOver: ['supports_platform_delivery' => true]); // platform delivery
    $v = makeShop(price: 30000);                                                    // vendor delivery
    enableVendorDelivery($v['store'], ['flat_fee_amount' => 4000]);
    $c = makeShop(price: 45000);                                                    // pickup
    foreach ([$p, $v, $c] as $s) {
        addToCart($t, $s['offer'], 1);
    }

    // Checkout prices platform delivery from the fee rule: 5000 + 2000/km × ~1.43 km.
    $quote = $this->postJson('/api/v1/checkout/quote', [
        'address_id' => $address->uuid,
        'fulfillment' => [['store' => $p['store']->uuid, 'method' => 'platform_delivery'], ['store' => $c['store']->uuid, 'method' => 'pickup']],
    ], bearer($t))->assertOk()->json('data');
    $groups = collect($quote['groups'])->keyBy('store.uuid');
    $platformFee = $groups[$p['store']->uuid]['delivery_fee']['amount'];
    expect($groups[$p['store']->uuid]['fulfillment']['method'])->toBe('platform_delivery')
        ->and($platformFee)->toBeGreaterThan(7800)->toBeLessThan(7950)
        ->and($groups[$v['store']->uuid]['fulfillment']['method'])->toBe('vendor_delivery')
        ->and($groups[$c['store']->uuid]['fulfillment']['method'])->toBe('pickup');

    $order = $this->postJson('/api/v1/orders', ['quote_id' => $quote['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data');
    $vos = collect($order['vendor_orders'])->keyBy('store.uuid');
    $pVo = $vos[$p['store']->uuid];
    $vVo = $vos[$v['store']->uuid];
    $cVo = $vos[$c['store']->uuid];

    // ---- 1. Platform delivery --------------------------------------------------------
    [$driverUser, $dt, $driver] = onlineDriver();
    $driverUser->forceFill(['name' => 'Karim Ahmadi'])->save();
    vendorReady($p, $pVo['uuid']);
    dispatchOutbox(); // Delivery opens the job and offers wave 1
    $job = DB::table('delivery_jobs')->where('deliverable_uuid', $pVo['uuid'])->first();
    $commission = intdiv($platformFee * 2000, 10000);
    expect($job->mode)->toBe('platform')->and($job->status)->toBe('offering')->and((int) $job->wave)->toBe(1)
        ->and((int) $job->fee_amount)->toBe($platformFee)
        ->and((int) $job->platform_commission_amount)->toBe($commission)
        ->and((int) $job->driver_earning_amount)->toBe($platformFee - $commission)
        ->and((int) $job->cod_amount)->toBe($pVo['totals']['total']['amount'])
        ->and(DB::table('delivery_fee_breakdowns')->where('delivery_job_id', $job->id)->value('rule_id'))->toBe($rule->id);

    $offers = $this->getJson('/api/v1/driver/offers', bearer($dt))->assertOk()->json('data');
    expect($offers)->toHaveCount(1)
        ->and($offers[0]['job']['earning']['amount'])->toBe($platformFee - $commission)
        ->and($offers[0]['job']['dropoff'])->toBe(['province' => ['code' => 'AF-KAB', 'name' => $offers[0]['job']['dropoff']['province']['name']]])
        ->and(json_encode($offers))->not->toContain('Behind the blue mosque')->not->toContain('+93790000001');

    $accepted = $this->postJson("/api/v1/driver/offers/{$offers[0]['uuid']}/accept", [], bearer($dt))->assertOk()->json('data');
    expect($accepted['status'])->toBe('assigned')
        ->and($accepted['dropoff']['landmark'])->toBe('Behind the blue mosque') // now visible to the assigned courier
        ->and($accepted['dropoff']['recipient_phone'])->toBe('+93790000001');

    // The customer sees the courier and the code; no position until pickup.
    $track = $this->getJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$pVo['uuid']}/delivery", bearer($t))->assertOk()->json('data');
    expect($track['job']['status'])->toBe('assigned')->and($track['delivery_code'])->toBe(DeliveryCodes::for($pVo['uuid']))
        ->and($track['courier']['vehicle_type'])->toBe('motorcycle')->and($track['courier_position'])->toBeNull();

    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/arrived-pickup", [], bearer($dt))->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($dt))->assertOk()->assertJsonPath('data.status', 'picked_up');
    expect(voStatus($pVo['uuid']))->toBe('out_for_delivery')
        ->and(DB::table('order_status_history')->where('to_status', 'out_for_delivery')->value('actor_type'))->toBe('driver');

    $this->postJson('/api/v1/driver/locations', ['points' => [
        ['lat' => 34.535, 'lng' => 69.175, 'accuracy_m' => 8, 'recorded_at' => now()->subSeconds(10)->toIso8601String()],
        ['lat' => 34.538, 'lng' => 69.178, 'accuracy_m' => 6, 'recorded_at' => now()->toIso8601String()],
    ]], bearer($dt))->assertStatus(202)->assertJsonPath('data.accepted', 2);
    $res = $this->getJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$pVo['uuid']}/delivery", bearer($t))->assertOk();
    recordFixture('tracking', $res->json());
    $track = $res->json('data');
    expect($track['courier_position'])->toMatchArray(['lat' => 34.538, 'lng' => 69.178])
        ->and(DB::table('driver_locations')->where('delivery_job_id', $job->id)->count())->toBe(2);

    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/arrived-dropoff", [], bearer($dt))->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => DeliveryCodes::for($pVo['uuid'])], bearer($dt))
        ->assertOk()->assertJsonPath('data.status', 'delivered')->assertJsonPath('data.dropoff.recipient_phone', null);
    expect(voStatus($pVo['uuid']))->toBe('delivered')
        ->and(DB::table('delivery_proofs')->where('delivery_job_id', $job->id)->value('type'))->toBe('otp');
    $earnings = $this->getJson('/api/v1/driver/earnings', bearer($dt))->assertOk()->json();
    expect($earnings['data'][0]['net']['amount'])->toBe($platformFee - $commission)
        ->and($earnings['data'][0]['status'])->toBe('pending')
        ->and($earnings['data'][0]['cash_collected']['amount'])->toBe($pVo['totals']['total']['amount']);
    $track = $this->getJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$pVo['uuid']}/delivery", bearer($t))->assertOk()->json('data');
    expect($track['delivery_code'])->toBeNull()->and(collect($track['events'])->pluck('type')->all())
        ->toBe(['created', 'assigned', 'picked_up', 'arrived_dropoff', 'delivered']);

    // ---- 2. Vendor delivery ----------------------------------------------------------
    $vd = $this->postJson("/api/v1/vendor/businesses/{$v['business']->uuid}/drivers",
        ['phone' => '0781112233', 'name' => 'Karim', 'vehicle_type' => 'motorcycle'], bearer($v['token']))->assertCreated()->json('data');
    vendorReady($v, $vVo['uuid']);
    dispatchOutbox();
    $vJob = DB::table('delivery_jobs')->where('deliverable_uuid', $vVo['uuid'])->first();
    expect($vJob->mode)->toBe('vendor')->and($vJob->status)->toBe('pending')
        ->and((int) $vJob->fee_amount)->toBe(4000)->and((int) $vJob->driver_earning_amount)->toBe(0);
    expect(DB::table('delivery_offers')->where('delivery_job_id', $vJob->id)->count())->toBe(0); // never offered to platform drivers

    $this->postJson("/api/v1/vendor/businesses/{$v['business']->uuid}/orders/{$vVo['uuid']}/delivery/assign",
        ['driver' => $vd['uuid']], bearer($v['token']))->assertOk()->assertJsonPath('data.status', 'assigned')
        ->assertJsonPath('data.courier.name', 'Karim');

    // The store's driver signs in to the Driver app with an SMS code.
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '+93781112233'])->assertStatus(202);
    $vt = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+93781112233', 'code' => lastOtp('+93781112233'), 'device' => device('driver')])
        ->assertSuccessful()->json('data.token');
    $this->getJson('/api/v1/driver/offers', bearer($vt))->assertStatus(403)->assertJsonPath('code', 'PLATFORM_DRIVER_ONLY');
    $mine = $this->getJson('/api/v1/driver/jobs', bearer($vt))->assertOk()->json('data');
    expect($mine)->toHaveCount(1)->and($mine[0]['uuid'])->toBe($vJob->uuid)->and($mine[0]['earning'])->toBeNull();
    $this->postJson("/api/v1/driver/jobs/{$vJob->uuid}/picked-up", [], bearer($vt))->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$vJob->uuid}/deliver", ['code' => DeliveryCodes::for($vVo['uuid'])], bearer($vt))->assertOk();
    expect(voStatus($vVo['uuid']))->toBe('delivered')
        ->and(DB::table('driver_earnings')->where('delivery_job_id', $vJob->id)->exists())->toBeFalse(); // the platform pays nothing

    // ---- 3. Customer pickup (scenario 9) --------------------------------------------
    vendorReady($c, $cVo['uuid'], pickup: true);
    dispatchOutbox();
    expect(DB::table('delivery_jobs')->where('deliverable_uuid', $cVo['uuid'])->exists())->toBeFalse();
    $this->getJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$cVo['uuid']}/delivery", bearer($t))->assertNotFound();
    $this->postJson("/api/v1/vendor/businesses/{$c['business']->uuid}/orders/{$cVo['uuid']}/pickup-confirm",
        ['code' => PickupCodes::for($cVo['uuid'])], bearer($c['token']))->assertOk()->assertJsonPath('data.status', 'picked_up');

    // All three handed over; after the return window each completes.
    $this->travel(73)->hours();
    $this->artisan('orders:complete-due')->assertSuccessful();
    foreach ([$pVo, $vVo, $cVo] as $vo) {
        expect(voStatus($vo['uuid']))->toBe('completed');
    }
    expect(DB::table('orders')->where('uuid', $order['uuid'])->value('status'))->toBe('completed');
})->group('scenario-6');

it('scenario 9: a pickup order is handed over only with the customer\'s code', function () {
    [$customer, $t] = makeCustomer();
    $c = makeShop(price: 20000);
    addToCart($t, $c['offer'], 2);
    $quote = $this->postJson('/api/v1/checkout/quote', [], bearer($t))->assertOk()->json('data');
    $order = $this->postJson('/api/v1/orders', ['quote_id' => $quote['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated()->json('data');
    $vo = $order['vendor_orders'][0];
    expect($vo['fulfillment_method'])->toBe('pickup');
    $code = $this->getJson("/api/v1/orders/{$order['uuid']}", bearer($t))->assertOk()->json('data.vendor_orders.0.pickup.code');

    vendorReady($c, $vo['uuid'], pickup: true);
    $url = "/api/v1/vendor/businesses/{$c['business']->uuid}/orders/{$vo['uuid']}/pickup-confirm";
    $this->postJson($url, ['code' => $code === '000000' ? '111111' : '000000'], bearer($c['token']))->assertStatus(422)->assertJsonPath('code', 'PICKUP_CODE_INVALID');
    $this->postJson($url, ['code' => $code], bearer($c['token']))->assertOk()->assertJsonPath('data.status', 'picked_up');
    expect(DB::table('vendor_orders')->where('uuid', $vo['uuid'])->value('handed_over_at'))->not->toBeNull()
        ->and(DB::table('inventories')->where('store_product_id', $c['offer']->id)->value('on_hand'))->toBe(8);
})->group('scenario-9');

it('scenario 7: only eligible drivers are offered a job, nearest first, in growing waves; first accept wins', function () {
    kabulZone();
    deliveryFeeRule(null);
    config(['tolbazar.delivery.wave_size' => 2, 'tolbazar.delivery.max_waves' => 3]);
    $shop = makeShop(storeOver: ['supports_platform_delivery' => true]); // store at 34.53, 69.17

    [, $near, $dNear] = onlineDriver(34.531, 69.171);           // ~150 m
    [, $mid, $dMid] = onlineDriver(34.545, 69.17);              // ~1.7 km
    [, $far, $dFar] = onlineDriver(34.57, 69.17);               // ~4.4 km: only from wave 2 (5 km)
    [, $offline] = onlineDriver(34.5305, 69.1705, ['availability' => 'offline']);
    [, $stale, $dStale] = onlineDriver(34.5302, 69.1702);
    DB::update("UPDATE drivers SET last_location_at = now() - interval '1 hour' WHERE id = ?", [$dStale->id]);
    $pendingUser = User::factory()->create();
    platformDriver($pendingUser, ['status' => 'pending']);
    [, $busy, $dBusy] = onlineDriver(34.5301, 69.1701);         // already at capacity (1 job)

    // Another platform job keeps $busy busy.
    $other = makeShop(storeOver: ['supports_platform_delivery' => true]);
    [$c2, $t2] = makeCustomer();
    $a2 = makeAddress($c2);
    addToCart($t2, $other['offer'], 1);
    $q2 = $this->postJson('/api/v1/checkout/quote', ['address_id' => $a2->uuid, 'fulfillment' => [['store' => $other['store']->uuid, 'method' => 'platform_delivery']]], bearer($t2))->assertOk()->json('data');
    $o2 = $this->postJson('/api/v1/orders', ['quote_id' => $q2['quote_id'], 'payment_method' => 'cod'], bearer($t2) + idem())->assertCreated()->json('data');
    expect($o2['vendor_orders'][0]['fulfillment_method'])->toBe('platform_delivery');
    DB::update("UPDATE drivers SET availability = 'offline' WHERE id <> ?", [$dBusy->id]);
    vendorReady($other, $o2['vendor_orders'][0]['uuid']);
    dispatchOutbox();
    $busyOffer = $this->getJson('/api/v1/driver/offers', bearer($busy))->json('data.0.uuid');
    $this->postJson("/api/v1/driver/offers/$busyOffer/accept", [], bearer($busy))->assertOk();
    DB::update("UPDATE drivers SET availability = 'online' WHERE id IN (?, ?, ?, ?)", [$dNear->id, $dMid->id, $dFar->id, $dStale->id]);

    // The order to dispatch.
    [$customer, $t] = makeCustomer();
    $a1 = makeAddress($customer);
    addToCart($t, $shop['offer'], 1);
    $q = $this->postJson('/api/v1/checkout/quote', ['address_id' => $a1->uuid, 'fulfillment' => [['store' => $shop['store']->uuid, 'method' => 'platform_delivery']]], bearer($t))->assertOk()->json('data');
    $o = $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated()->json('data');
    $voUuid = $o['vendor_orders'][0]['uuid'];
    vendorReady($shop, $voUuid);
    dispatchOutbox();
    $job = DB::table('delivery_jobs')->where('deliverable_uuid', $voUuid)->first();

    $offered = fn () => DB::table('delivery_offers')->where('delivery_job_id', $job->id)->orderBy('id')->pluck('driver_id')->all();
    // Wave 1 (3 km, two drivers): nearest first; offline, stale, pending and busy drivers are never offered.
    expect($offered())->toBe([$dNear->id, $dMid->id]);
    $this->getJson('/api/v1/driver/offers', bearer($far))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/driver/offers', bearer($offline))->assertOk()->assertJsonCount(0, 'data');

    // Both decline → the next dispatch run starts wave 2 at once with a 5 km radius.
    foreach ([$near, $mid] as $tok) {
        $uuid = $this->getJson('/api/v1/driver/offers', bearer($tok))->json('data.0.uuid');
        $this->postJson("/api/v1/driver/offers/$uuid/reject", [], bearer($tok))->assertNoContent();
    }
    $this->artisan('delivery:dispatch')->assertSuccessful();
    expect($offered())->toBe([$dNear->id, $dMid->id, $dFar->id])
        ->and(DB::table('delivery_jobs')->where('id', $job->id)->value('wave'))->toBe(2);

    // An expired offer cannot be accepted.
    $farOffer = $this->getJson('/api/v1/driver/offers', bearer($far))->json('data.0.uuid');
    $this->travel(31)->seconds();
    $this->postJson("/api/v1/driver/offers/$farOffer/accept", [], bearer($far))->assertStatus(409)->assertJsonPath('code', 'OFFER_EXPIRED');

    // Wave 3 has nobody new; after it the job is escalated to the admin queue.
    $this->artisan('delivery:dispatch')->assertSuccessful();
    $this->travel(31)->seconds();
    $this->artisan('delivery:dispatch')->assertSuccessful();
    $job = DB::table('delivery_jobs')->where('id', $job->id)->first();
    expect($job->escalated_at)->not->toBeNull()->and($job->status)->toBe('offering');
    $res = $this->getJson('/api/v1/admin/delivery-jobs?escalated=1', bearer(adminToken()))->assertOk();
    recordFixture('admin-delivery-jobs', $res);
    $queue = $res->json('data');
    expect(collect($queue)->pluck('uuid')->all())->toContain($job->uuid);

    // Admin assigns the far driver; a late accept by anyone else is 409 OFFER_TAKEN.
    $this->postJson("/api/v1/admin/delivery-jobs/{$job->uuid}/assign", ['driver' => $dFar->uuid], bearer(adminToken()))
        ->assertOk()->assertJsonPath('data.status', 'assigned');
    $this->getJson("/api/v1/driver/jobs/{$job->uuid}", bearer($far))->assertOk();
    $this->getJson("/api/v1/driver/jobs/{$job->uuid}", bearer($near))->assertNotFound();
    expect(DB::table('audit_logs')->where('action', 'delivery.job_assigned_by_admin')->exists())->toBeTrue();
})->group('scenario-7');

it('does not offer platform delivery outside zones, without an address, or without a fee rule', function () {
    [$customer, $t] = makeCustomer();
    $shop = makeShop(storeOver: ['supports_platform_delivery' => true]);
    addToCart($t, $shop['offer'], 1);
    $reason = function (array $body) use ($t, $shop) {
        $g = collect($this->postJson('/api/v1/checkout/quote', $body, bearer($t))->assertOk()->json('data.groups'))->firstWhere('store.uuid', $shop['store']->uuid);

        return collect($g['fulfillment']['options'])->firstWhere('method', 'platform_delivery')['reason'];
    };
    $home = makeAddress($customer);
    expect($reason(['address_id' => $home->uuid]))->toBe('OUT_OF_AREA');           // no zone yet
    $zone = kabulZone();
    expect($reason(['address_id' => $home->uuid]))->toBe('NOT_YET_AVAILABLE');     // zone, but no fee rule
    deliveryFeeRule($zone);
    expect($reason(['address_id' => $home->uuid]))->toBeNull();
    $mazar = makeAddress($customer, 36.70, 67.11);                                   // drop-off outside every zone
    expect($reason(['address_id' => $mazar->uuid]))->toBe('OUT_OF_AREA');
    $noPlatform = makeShop(); // store does not allow it
    addToCart($t, $noPlatform['offer'], 1);
    $g = collect($this->postJson('/api/v1/checkout/quote', ['address_id' => $home->uuid], bearer($t))->json('data.groups'))->firstWhere('store.uuid', $noPlatform['store']->uuid);
    expect(collect($g['fulfillment']['options'])->firstWhere('method', 'platform_delivery')['reason'])->toBe('NOT_OFFERED');
});
