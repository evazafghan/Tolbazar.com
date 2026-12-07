<?php

use App\Modules\Delivery\Services\DeliveryCodes;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

it('locks the delivery code after too many wrong attempts', function () {
    [, $dt] = onlineDriver();
    [, , , $vo, $job] = readyDeliveryOrder();
    takeOffer($dt);
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($dt))->assertOk();
    $wrong = DeliveryCodes::for($vo['uuid']) === '000000' ? '111111' : '000000';
    for ($i = 4; $i >= 1; $i--) {
        $this->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => $wrong], bearer($dt))
            ->assertStatus(422)->assertJsonPath('code', 'DELIVERY_CODE_INVALID')->assertJsonPath('attempts_left', $i);
    }
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => $wrong], bearer($dt))->assertStatus(429)->assertJsonPath('code', 'DELIVERY_CODE_LOCKED');
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => DeliveryCodes::for($vo['uuid'])], bearer($dt))
        ->assertStatus(429)->assertJsonPath('code', 'DELIVERY_CODE_LOCKED');
    expect(DB::table('vendor_orders')->where('uuid', $vo['uuid'])->value('status'))->toBe('out_for_delivery');
});

it('a failed delivery returns the order to the store, which can ask for a courier again', function () {
    [, $dt, $driver] = onlineDriver();
    [$shop, , , $vo, $job] = readyDeliveryOrder();
    takeOffer($dt);
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($dt))->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/fail", ['reason_code' => 'other'], bearer($dt))->assertStatus(422);
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/fail", ['reason_code' => 'customer_unreachable'], bearer($dt))
        ->assertOk()->assertJsonPath('data.status', 'failed');
    expect(DB::table('vendor_orders')->where('uuid', $vo['uuid'])->value('status'))->toBe('ready')
        ->and(DB::table('driver_earnings')->count())->toBe(0);
    dispatchOutbox(); // the "back to ready" event does not re-dispatch by itself
    expect(DB::table('delivery_jobs')->where('deliverable_uuid', $vo['uuid'])->count())->toBe(1);

    $again = $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}/delivery/redispatch", [], bearer($shop['token']))
        ->assertCreated()->json('data');
    expect($again['status'])->toBe('offering')->and($again['uuid'])->not->toBe($job->uuid);
    // The same driver may get it again (a new job, new offers).
    expect(DB::table('delivery_offers')->where('driver_id', $driver->id)->count())->toBe(2);
    $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}/delivery/redispatch", [], bearer($shop['token']))
        ->assertCreated()->assertJsonPath('data.uuid', $again['uuid']); // idempotent while one is live
});

it('cancelling the order before pickup ends the job; a released job is offered again', function () {
    [, $dt, $d1] = onlineDriver();
    [, $dt2, $d2] = onlineDriver(34.532, 69.172);
    [$shop, , , $vo, $job] = readyDeliveryOrder();
    $first = takeOffer($dt);
    $mine = $first['uuid'] === $job->uuid ? $dt : $dt2;
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/release", [], bearer($mine))->assertOk()->assertJsonPath('data.status', 'offering');
    // Offered again from wave 1, to drivers who have not had it: both already had an offer, so nobody yet.
    expect(DB::table('delivery_jobs')->where('id', $job->id)->value('wave'))->toBe(1)
        ->and(DB::table('delivery_offers')->where('delivery_job_id', $job->id)->where('response', 'pending')->count())->toBe(0);
    [, $dt3, $d3] = onlineDriver(34.533, 69.173);
    $this->travel(31)->seconds();
    $this->artisan('delivery:dispatch')->assertSuccessful();
    expect(DB::table('delivery_offers')->where('delivery_job_id', $job->id)->where('response', 'pending')->pluck('driver_id')->all())->toBe([$d3->id]);
    expect(DB::table('delivery_tracking_events')->where('delivery_job_id', $job->id)->where('type', 'reassigned')->exists())->toBeTrue();

    $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}/cancel",
        ['reason_code' => 'cannot_fulfil', 'reason' => 'Out of stock after all'], bearer($shop['token']))->assertOk();
    dispatchOutbox();
    expect(DB::table('delivery_jobs')->where('id', $job->id)->value('status'))->toBe('cancelled');
    $this->getJson('/api/v1/driver/offers', bearer($dt2))->assertOk()->assertJsonCount(0, 'data');
});

it('the store assigns and reassigns its own drivers before pickup, never after', function () {
    [$shop, , , $vo, $job] = readyDeliveryOrder('vendor_delivery');
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}";
    $a = $this->postJson("$base/drivers", ['phone' => '0781000001', 'name' => 'Aziz', 'vehicle_type' => 'motorcycle'], bearer($shop['token']))->assertCreated()->json('data');
    $b = $this->postJson("$base/drivers", ['phone' => '0781000002', 'name' => 'Bashir', 'vehicle_type' => 'bicycle'], bearer($shop['token']))->assertCreated()->json('data');
    $this->postJson("$base/drivers", ['phone' => '0781000001', 'name' => 'Aziz', 'vehicle_type' => 'car'], bearer($shop['token']))->assertStatus(409);

    $this->postJson("$base/orders/{$vo['uuid']}/delivery/assign", ['driver' => $a['uuid']], bearer($shop['token']))->assertOk();
    $this->postJson("$base/orders/{$vo['uuid']}/delivery/assign", ['driver' => $b['uuid']], bearer($shop['token']))
        ->assertOk()->assertJsonPath('data.courier.name', 'Bashir');
    expect(DB::table('delivery_assignments')->where('delivery_job_id', $job->id)->pluck('status')->all())->toBe(['reassigned', 'active']);
    // Busy drivers cannot be deactivated; idle ones can, and inactive ones cannot be assigned.
    $this->patchJson("$base/drivers/{$b['uuid']}", ['status' => 'inactive'], bearer($shop['token']))->assertStatus(409)->assertJsonPath('code', 'DRIVER_HAS_ACTIVE_JOB');
    $this->patchJson("$base/drivers/{$a['uuid']}", ['status' => 'inactive'], bearer($shop['token']))->assertOk()->assertJsonPath('data.status', 'inactive');
    $this->postJson("$base/orders/{$vo['uuid']}/delivery/assign", ['driver' => $a['uuid']], bearer($shop['token']))->assertStatus(409)->assertJsonPath('code', 'DRIVER_INACTIVE');

    $bt = tokenFor(User::query()->where('phone', '+93781000002')->sole(), 'driver');
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($bt))->assertOk();
    $this->postJson("$base/orders/{$vo['uuid']}/delivery/assign", ['driver' => $b['uuid']], bearer($shop['token']))->assertStatus(409)->assertJsonPath('code', 'JOB_NOT_ASSIGNABLE');
    // Staff can see the store's delivery jobs; the platform redispatch does not apply.
    $this->getJson("$base/delivery-jobs", bearer($shop['token']))->assertOk()->assertJsonPath('data.0.status', 'picked_up');
    $this->postJson("$base/orders/{$vo['uuid']}/delivery/redispatch", [], bearer($shop['token']))->assertStatus(409)->assertJsonPath('code', 'NOT_PLATFORM_DELIVERY');
});

it('two drivers cannot both take a job', function () {
    [, $dt1] = onlineDriver();
    [, $dt2] = onlineDriver(34.5305, 69.1705);
    [, , , , $job] = readyDeliveryOrder();
    $o1 = $this->getJson('/api/v1/driver/offers', bearer($dt1))->json('data.0.uuid');
    $o2 = $this->getJson('/api/v1/driver/offers', bearer($dt2))->json('data.0.uuid');
    $this->postJson("/api/v1/driver/offers/$o1/accept", [], bearer($dt1))->assertOk();
    $this->postJson("/api/v1/driver/offers/$o2/accept", [], bearer($dt2))->assertStatus(409)->assertJsonPath('code', 'OFFER_TAKEN');
    $this->postJson("/api/v1/driver/offers/$o1/accept", [], bearer($dt2))->assertNotFound(); // someone else's offer
    expect(DB::table('delivery_assignments')->where('delivery_job_id', $job->id)->count())->toBe(1);
});
