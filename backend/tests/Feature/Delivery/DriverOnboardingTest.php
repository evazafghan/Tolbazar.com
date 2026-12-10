<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('documents'));

it('a customer applies to drive, is reviewed by TolBazar, and can then use the driver app', function () {
    [$user, $t] = makeCustomer();
    $this->getJson('/api/v1/driver-application', bearer($t))->assertNotFound();
    $app = $this->postJson('/api/v1/driver-application', ['province_code' => 'AF-KAB', 'vehicle_type' => 'motorcycle', 'plate_number' => 'KBL 1234'], bearer($t))
        ->assertCreated()->json('data');
    expect($app['status'])->toBe('pending')->and($app['province']['code'])->toBe('AF-KAB');
    $this->postJson('/api/v1/driver-application', ['province_code' => 'AF-KAB', 'vehicle_type' => 'car'], bearer($t))
        ->assertStatus(409)->assertJsonPath('code', 'DRIVER_APPLICATION_EXISTS');
    $this->post('/api/v1/driver-application/documents', ['type' => 'licence', 'file' => fakePdf()], bearer($t))->assertCreated();
    $this->post('/api/v1/driver-application/documents', ['type' => 'passport', 'file' => fakePdf()], bearer($t))->assertStatus(422);

    // Not approved yet: no driver app.
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $user->phone]);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => $user->phone, 'code' => lastOtp($user->phone), 'device' => device('driver')])
        ->assertStatus(403)->assertJsonPath('code', 'DRIVER_NOT_APPROVED');

    $admin = adminToken();
    $this->getJson('/api/v1/admin/drivers', bearer($t))->assertStatus(403);
    $res = $this->getJson('/api/v1/admin/drivers?status=pending', bearer($admin))->assertOk();
    recordFixture('admin-drivers', $res);
    $list = $res->json('data');
    expect($list)->toHaveCount(1)->and($list[0]['user']['phone'])->toBe($user->phone)->and($list[0]['documents'][0]['type'])->toBe('licence');
    $doc = $list[0]['documents'][0]['uuid'];
    $this->get("/api/v1/admin/drivers/{$app['uuid']}/documents/$doc/file", bearer($admin))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->postJson("/api/v1/admin/drivers/{$app['uuid']}/documents/$doc/review", ['status' => 'approved'], bearer($admin))->assertOk();
    $this->postJson("/api/v1/admin/drivers/{$app['uuid']}/approve", ['max_concurrent_jobs' => 2], bearer($admin))
        ->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.max_concurrent_jobs', 2);
    expect(DB::table('audit_logs')->where('action', 'delivery.driver_approved')->exists())->toBeTrue();

    $this->postJson('/api/v1/auth/otp/request', ['phone' => $user->phone]);
    $this->travel(2)->minutes();
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $user->phone]);
    $dt = $this->postJson('/api/v1/auth/otp/verify', ['phone' => $user->phone, 'code' => lastOtp($user->phone), 'device' => device('driver')])
        ->assertOk()->json('data.token');
    $this->getJson('/api/v1/driver/me', bearer($dt))->assertOk()->assertJsonPath('data.platform.status', 'approved')->assertJsonPath('data.vendor', []);

    // Going online needs a recent position.
    $this->postJson('/api/v1/driver/availability', ['online' => true], bearer($dt))->assertStatus(409)->assertJsonPath('code', 'LOCATION_REQUIRED');
    $this->postJson('/api/v1/driver/locations', ['points' => [['lat' => 34.53, 'lng' => 69.17, 'recorded_at' => now()->addSecond()->toIso8601String()]]], bearer($dt))->assertStatus(202);
    $this->postJson('/api/v1/driver/locations', ['points' => [['lat' => 34.53, 'lng' => 69.17, 'recorded_at' => now()->subDays(2)->toIso8601String()]]], bearer($dt))->assertStatus(422);
    $this->postJson('/api/v1/driver/availability', ['online' => true], bearer($dt))->assertOk()->assertJsonPath('data.availability', 'online');

    // Suspension takes the driver offline and stops offers, but they can still sign in and see earnings.
    $this->postJson("/api/v1/admin/drivers/{$app['uuid']}/suspend", ['note' => 'Documents expired'], bearer($admin))->assertOk()->assertJsonPath('data.availability', 'offline');
    $this->getJson('/api/v1/driver/offers', bearer($dt))->assertStatus(403)->assertJsonPath('code', 'DRIVER_NOT_APPROVED');
    $this->getJson('/api/v1/driver/earnings', bearer($dt))->assertOk();
    $this->postJson("/api/v1/admin/drivers/{$app['uuid']}/reinstate", [], bearer($admin))->assertOk()->assertJsonPath('data.status', 'approved');
});

it('a rejected applicant may apply again; customer and vendor tokens cannot use the driver app', function () {
    [$user, $t] = makeCustomer();
    $uuid = $this->postJson('/api/v1/driver-application', ['province_code' => 'AF-KAB', 'vehicle_type' => 'bicycle'], bearer($t))->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/drivers/$uuid/reject", ['note' => 'Photo unreadable'], bearer(adminToken()))->assertOk();
    $this->getJson('/api/v1/driver-application', bearer($t))->assertOk()->assertJsonPath('data.review_note', 'Photo unreadable');
    $this->postJson('/api/v1/driver-application', ['province_code' => 'AF-KAB', 'vehicle_type' => 'car'], bearer($t))
        ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.uuid', $uuid);

    $this->getJson('/api/v1/driver/me', bearer($t))->assertStatus(403)->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');
    $this->getJson('/api/v1/driver/jobs')->assertStatus(401);
})->group('scenario-22');

it('admins manage zones and fee rules; only permitted roles', function () {
    $admin = adminToken();
    $area = ['type' => 'Polygon', 'coordinates' => [[[69.05, 34.45], [69.30, 34.45], [69.30, 34.62], [69.05, 34.62], [69.05, 34.45]]]];
    $zone = $this->postJson('/api/v1/admin/delivery-zones', ['province_code' => 'AF-KAB', 'name' => ['ps' => 'کابل', 'fa' => 'کابل', 'en' => 'Kabul'], 'area' => $area], bearer($admin))
        ->assertCreated()->json('data');
    expect($zone['area']['type'])->toBe('MultiPolygon')->and($zone['area_km2'])->toBeGreaterThan(400);
    $bad = ['type' => 'Polygon', 'coordinates' => [[[69.0, 34.0], [69.1, 34.1], [69.1, 34.0], [69.0, 34.1], [69.0, 34.0]]]]; // self-intersecting
    $this->postJson('/api/v1/admin/delivery-zones', ['province_code' => 'AF-KAB', 'name' => ['ps' => 'x', 'fa' => 'x', 'en' => 'x'], 'area' => $bad], bearer($admin))
        ->assertStatus(422)->assertJsonPath('errors.area.0', 'AREA_INVALID');

    $rule = $this->postJson('/api/v1/admin/delivery-fee-rules', ['zone' => $zone['uuid'], 'base_amount' => 5000, 'per_km_amount' => 1500,
        'min_amount' => 6000, 'max_amount' => 30000, 'platform_commission_bps' => 1500], bearer($admin))->assertCreated()->json('data');
    expect($rule['zone']['uuid'])->toBe($zone['uuid'])->and($rule['base']['amount'])->toBe(5000);
    recordFixture('admin-delivery-fee-rules', $this->getJson('/api/v1/admin/delivery-fee-rules', bearer($admin))->assertOk());
    recordFixture('admin-delivery-zones', $this->getJson('/api/v1/admin/delivery-zones', bearer($admin))->assertOk());
    $this->postJson("/api/v1/admin/delivery-fee-rules/{$rule['uuid']}/deactivate", [], bearer($admin))->assertOk()->assertJsonPath('data.is_active', false);
    $this->patchJson("/api/v1/admin/delivery-zones/{$zone['uuid']}", ['is_active' => false], bearer($admin))->assertOk()->assertJsonPath('data.is_active', false);
    expect(DB::table('audit_logs')->where('action', 'delivery.fee_rule_created')->exists())->toBeTrue();

    $support = adminToken('admin_support');
    $this->getJson('/api/v1/admin/delivery-fee-rules', bearer($support))->assertStatus(403);
    $this->getJson('/api/v1/admin/delivery-zones', bearer($support))->assertStatus(403);
    $this->getJson('/api/v1/admin/delivery-jobs', bearer($support))->assertStatus(403);
});
