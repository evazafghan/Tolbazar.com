<?php

use App\Modules\Identity\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Acceptance scenario 8: a vendor driver cannot access another vendor's orders, and no vendor can
 * reach another vendor's drivers or delivery jobs (CLAUDE.md rule 8). API (404) and database.
 */

it('scenario 8: a vendor driver sees and touches only their own business\'s deliveries', function () {
    [$shopA, , , $voA, $jobA] = readyDeliveryOrder('vendor_delivery');
    [$shopB, , , $voB, $jobB] = readyDeliveryOrder('vendor_delivery');
    $dA = $this->postJson("/api/v1/vendor/businesses/{$shopA['business']->uuid}/drivers", ['phone' => '0782000001', 'name' => 'Driver A', 'vehicle_type' => 'motorcycle'], bearer($shopA['token']))->assertCreated()->json('data');
    $dB = $this->postJson("/api/v1/vendor/businesses/{$shopB['business']->uuid}/drivers", ['phone' => '0782000002', 'name' => 'Driver B', 'vehicle_type' => 'motorcycle'], bearer($shopB['token']))->assertCreated()->json('data');
    $this->postJson("/api/v1/vendor/businesses/{$shopB['business']->uuid}/orders/{$voB['uuid']}/delivery/assign", ['driver' => $dB['uuid']], bearer($shopB['token']))->assertOk();
    $this->postJson("/api/v1/vendor/businesses/{$shopA['business']->uuid}/orders/{$voA['uuid']}/delivery/assign", ['driver' => $dA['uuid']], bearer($shopA['token']))->assertOk();
    $ta = tokenFor(User::query()->where('phone', '+93782000001')->sole(), 'driver');

    // Driver A lists only A's job and gets 404 for every action on B's.
    expect(collect($this->getJson('/api/v1/driver/jobs', bearer($ta))->assertOk()->json('data'))->pluck('uuid')->all())->toBe([$jobA->uuid]);
    $this->getJson("/api/v1/driver/jobs/{$jobB->uuid}", bearer($ta))->assertNotFound();
    foreach (['arrived-pickup', 'picked-up', 'arrived-dropoff', 'release'] as $step) {
        $this->postJson("/api/v1/driver/jobs/{$jobB->uuid}/$step", [], bearer($ta))->assertNotFound();
    }
    $this->postJson("/api/v1/driver/jobs/{$jobB->uuid}/deliver", ['code' => '123456'], bearer($ta))->assertNotFound();
    $this->postJson("/api/v1/driver/jobs/{$jobB->uuid}/fail", ['reason_code' => 'customer_refused'], bearer($ta))->assertNotFound();
    expect(json_encode($this->getJson('/api/v1/driver/jobs', bearer($ta))->json()))->not->toContain($voB['uuid']);
    // Platform-only endpoints refuse vendor drivers.
    foreach (['offers', 'earnings'] as $p) {
        $this->getJson("/api/v1/driver/$p", bearer($ta))->assertStatus(403)->assertJsonPath('code', 'PLATFORM_DRIVER_ONLY');
    }
    $this->postJson('/api/v1/driver/availability', ['online' => true], bearer($ta))->assertStatus(403)->assertJsonPath('code', 'PLATFORM_DRIVER_ONLY');
    expect(DB::table('delivery_jobs')->where('id', $jobB->id)->value('status'))->toBe('assigned');
})->group('scenario-8');

it('scenario 8: every vendor delivery route is 404 for another business', function () {
    [$shopA, , , $voA] = readyDeliveryOrder('vendor_delivery');
    [$shopB] = [makeShop()];
    $dA = $this->postJson("/api/v1/vendor/businesses/{$shopA['business']->uuid}/drivers", ['phone' => '0782000011', 'name' => 'Driver A', 'vehicle_type' => 'car'], bearer($shopA['token']))->assertCreated()->json('data');
    $dB = $this->postJson("/api/v1/vendor/businesses/{$shopB['business']->uuid}/drivers", ['phone' => '0782000012', 'name' => 'Driver B', 'vehicle_type' => 'car'], bearer($shopB['token']))->assertCreated()->json('data');
    $a = "/api/v1/vendor/businesses/{$shopA['business']->uuid}";
    $b = "/api/v1/vendor/businesses/{$shopB['business']->uuid}";
    $tB = bearer($shopB['token']);

    // B using A's business: not a member → 404 on all 7 routes.
    $this->getJson("$a/drivers", $tB)->assertNotFound();
    $this->postJson("$a/drivers", ['phone' => '0782000013', 'name' => 'X', 'vehicle_type' => 'car'], $tB)->assertNotFound();
    $this->patchJson("$a/drivers/{$dA['uuid']}", ['status' => 'inactive'], $tB)->assertNotFound();
    $this->getJson("$a/delivery-jobs", $tB)->assertNotFound();
    $this->getJson("$a/orders/{$voA['uuid']}/delivery", $tB)->assertNotFound();
    $this->postJson("$a/orders/{$voA['uuid']}/delivery/assign", ['driver' => $dB['uuid']], $tB)->assertNotFound();
    $this->postJson("$a/orders/{$voA['uuid']}/delivery/redispatch", [], $tB)->assertNotFound();
    // B in its own business, pointing at A's order or driver: still 404.
    $this->patchJson("$b/drivers/{$dA['uuid']}", ['status' => 'inactive'], $tB)->assertNotFound();
    $this->getJson("$b/orders/{$voA['uuid']}/delivery", $tB)->assertNotFound();
    $this->postJson("$b/orders/{$voA['uuid']}/delivery/assign", ['driver' => $dB['uuid']], $tB)->assertNotFound();
    $this->postJson("$b/orders/{$voA['uuid']}/delivery/redispatch", [], $tB)->assertNotFound();
    // A cannot assign B's driver to its own order.
    $this->postJson("$a/orders/{$voA['uuid']}/delivery/assign", ['driver' => $dB['uuid']], bearer($shopA['token']))->assertNotFound();
    expect($this->getJson("$b/delivery-jobs", $tB)->assertOk()->json('data'))->toBe([])
        ->and(DB::table('vendor_drivers')->where('uuid', $dA['uuid'])->value('status'))->toBe('active');
})->group('scenario-8', 'scenario-22');

it('scenario 8 (database): cross-business and cross-model assignments are impossible', function () {
    [$shopA, , , , $jobA] = readyDeliveryOrder('vendor_delivery');
    [, , , , $platformJob] = readyDeliveryOrder('platform_delivery');
    $shopB = makeShop();
    $userB = User::factory()->create();
    DB::table('vendor_drivers')->insert(['uuid' => (string) Str::uuid7(), 'business_id' => $shopB['business']->id, 'user_id' => $userB->id, 'name' => 'B', 'vehicle_type' => 'car']);
    $vdB = DB::table('vendor_drivers')->where('user_id', $userB->id)->first();
    $platform = platformDriver(User::factory()->create());

    $insert = fn (array $row) => DB::transaction(fn () => DB::table('delivery_assignments')->insert($row + ['uuid' => (string) Str::uuid7()]));
    // B's driver on A's job, even with a forged business_id (composite FK / trigger).
    expect(fn () => $insert(['delivery_job_id' => $jobA->id, 'vendor_driver_id' => $vdB->id, 'business_id' => $shopA['business']->id]))->toThrow(QueryException::class);
    expect(fn () => $insert(['delivery_job_id' => $jobA->id, 'vendor_driver_id' => $vdB->id, 'business_id' => $shopB['business']->id]))->toThrow(QueryException::class);
    // A platform driver cannot take a vendor job, nor a vendor driver a platform job.
    expect(fn () => $insert(['delivery_job_id' => $jobA->id, 'driver_id' => $platform->id]))->toThrow(QueryException::class);
    expect(fn () => $insert(['delivery_job_id' => $platformJob->id, 'vendor_driver_id' => $vdB->id, 'business_id' => $shopB['business']->id]))->toThrow(QueryException::class);
    // Both kinds at once is refused.
    expect(fn () => $insert(['delivery_job_id' => $platformJob->id, 'driver_id' => $platform->id, 'vendor_driver_id' => $vdB->id, 'business_id' => $shopB['business']->id]))->toThrow(QueryException::class);
    // One active assignment per job.
    $insert(['delivery_job_id' => $platformJob->id, 'driver_id' => $platform->id]);
    expect(fn () => $insert(['delivery_job_id' => $platformJob->id, 'driver_id' => $platform->id]))->toThrow(QueryException::class);
    // Tracking is append-only.
    expect(fn () => DB::transaction(fn () => DB::table('delivery_tracking_events')->where('delivery_job_id', $jobA->id)->delete()))->toThrow(QueryException::class);
})->group('scenario-8');
