<?php

// Acceptance scenario 3: a vendor creates a store.

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('creates a store and opens it once the business is approved and the store is ready (scenario 3)', function () {
    [$b, , $t] = makeBusiness('pending_review');
    $h = bearer($t) + ['Accept-Language' => 'en'];
    $base = "/api/v1/vendor/businesses/{$b->uuid}/stores";

    $s = $this->postJson($base, storePayload(['slug' => 'rahimi-kabul', 'supports_pickup' => true, 'min_order_amount' => 50000]), $h)
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.name', 'Kabul Branch')
        ->assertJsonPath('data.phone', '+93700000001')
        ->assertJsonPath('data.province.code', 'AF-KAB')
        ->assertJsonPath('data.min_order.amount', 50000)
        ->assertJsonPath('data.min_order.formatted', fn ($v) => str_replace("\u{00A0}", ' ', $v) === 'AFN 500')
        ->assertJsonPath('data.fulfillment_methods', ['pickup'])
        ->json('data.uuid');

    // Not visible publicly yet
    $this->getJson('/api/v1/stores/rahimi-kabul')->assertNotFound();

    // Can't open: business not approved, no hours
    $this->patchJson("$base/$s", ['status' => 'active'], $h)
        ->assertStatus(409)->assertJsonPath('code', 'STORE_NOT_READY')->assertJsonPath('missing', ['business_approved', 'opening_hours']);

    DB::table('businesses')->where('id', $b->id)->update(['status' => 'approved', 'approved_at' => now()]);
    $this->putJson("$base/$s/hours", ['hours' => weekHours()], $h)->assertOk()->assertJsonCount(7, 'data')
        ->assertJsonPath('data.6', ['weekday' => 6, 'is_closed' => true, 'opens_at' => null, 'closes_at' => null]);

    $this->patchJson("$base/$s", ['status' => 'active'], $h)->assertOk()->assertJsonPath('data.status', 'active');

    // Public storefront (no private business data)
    $front = $this->getJson('/api/v1/stores/rahimi-kabul', ['Accept-Language' => 'ps-AF'])->assertOk()
        ->assertJsonPath('data.name', 'د کابل څانګه')
        ->assertJsonPath('data.fulfillment_methods', ['pickup'])
        ->assertJsonPath('data.hours.0.opens_at', '08:00')
        ->json('data');
    expect(json_encode($front))->not->toContain('legal_name')->not->toContain('tax')->not->toContain('"id"');

    // Suspending the business hides the store
    DB::table('businesses')->where('id', $b->id)->update(['status' => 'suspended', 'status_reason' => 'x']);
    $this->getJson('/api/v1/stores/rahimi-kabul')->assertNotFound();
})->group('scenario-3');

it('needs at least one fulfilment method to open', function () {
    [$b, , $t] = makeBusiness('approved');
    $h = bearer($t);
    $base = "/api/v1/vendor/businesses/{$b->uuid}/stores";
    $s = $this->postJson($base, storePayload(), $h)->json('data.uuid');
    $this->putJson("$base/$s/hours", ['hours' => weekHours()], $h)->assertOk();

    $this->patchJson("$base/$s", ['status' => 'active'], $h)->assertStatus(409)->assertJsonPath('missing', ['fulfillment_method']);

    $this->putJson("$base/$s/delivery-settings", [
        'is_enabled' => true, 'fee_mode' => 'flat', 'flat_fee_amount' => 10000, 'free_over_amount' => 200000,
        'max_distance_km' => 8, 'delivery_time_min' => 30, 'delivery_time_max' => 60,
    ], $h)->assertOk()->assertJsonPath('data.flat_fee.amount', 10000)->assertJsonPath('data.base_fee', null);

    $this->patchJson("$base/$s", ['status' => 'active'], $h)->assertOk()->assertJsonPath('data.fulfillment_methods', ['vendor_delivery']);
});

it('validates delivery settings per fee mode, also at the database', function () {
    [$b, , $t] = makeBusiness('approved');
    $h = bearer($t);
    $base = "/api/v1/vendor/businesses/{$b->uuid}/stores";
    $s = $this->postJson($base, storePayload(), $h)->json('data.uuid');

    $this->putJson("$base/$s/delivery-settings", ['is_enabled' => true, 'fee_mode' => 'by_distance', 'max_distance_km' => 5, 'delivery_time_min' => 30, 'delivery_time_max' => 20], $h)
        ->assertStatus(422)
        ->assertJsonPath('errors.base_fee_amount', ['REQUIRED_IF'])
        ->assertJsonPath('errors.per_km_amount', ['REQUIRED_IF'])
        ->assertJsonPath('errors.delivery_time_max', ['GTE']);

    $this->putJson("$base/$s/delivery-settings", ['is_enabled' => true, 'fee_mode' => 'by_distance', 'base_fee_amount' => 5000, 'per_km_amount' => 1500, 'max_distance_km' => 12.5, 'delivery_time_min' => 30, 'delivery_time_max' => 90], $h)
        ->assertOk()->assertJsonPath('data.per_km.amount', 1500)->assertJsonPath('data.max_distance_km', 12.5);

    $storeId = DB::table('stores')->where('uuid', $s)->value('id');
    expect(fn () => DB::transaction(fn () => DB::table('vendor_delivery_settings')->where('store_id', $storeId)->update(['base_fee_amount' => null])))
        ->toThrow(QueryException::class, 'vds_distance');
});

it('validates hours, slugs, location and translations', function () {
    [$b, , $t] = makeBusiness('approved');
    $h = bearer($t);
    $base = "/api/v1/vendor/businesses/{$b->uuid}/stores";

    $this->postJson($base, storePayload(['slug' => 'admin']), $h)->assertStatus(422)->assertJsonPath('errors.slug', ['NOT_IN']);
    $this->postJson($base, storePayload(['slug' => 'Bad Slug!']), $h)->assertStatus(422)->assertJsonPath('errors.slug', ['REGEX']);
    $this->postJson($base, storePayload(['slug' => 'taken']), $h)->assertCreated();
    $this->postJson($base, storePayload(['slug' => 'taken']), $h)->assertStatus(422)->assertJsonPath('errors.slug', ['UNIQUE']);
    $this->postJson($base, storePayload(['location' => ['lat' => 40.7, 'lng' => -74]]), $h)->assertStatus(422);
    $this->postJson($base, storePayload(['name' => ['de' => 'Laden']]), $h)->assertStatus(422)->assertJsonPath('errors.name', ['TRANSLATABLE_INVALID']);
    $this->postJson($base, storePayload(['status' => 'active']), $h)->assertStatus(422)->assertJsonPath('errors.status', ['PROHIBITED']);

    $s = $this->postJson($base, storePayload(), $h)->json('data.uuid');
    $bad = weekHours();
    $bad[1]['weekday'] = 0; // duplicate
    $this->putJson("$base/$s/hours", ['hours' => $bad], $h)->assertStatus(422);
    $this->putJson("$base/$s/hours", ['hours' => array_slice(weekHours(), 0, 6)], $h)->assertStatus(422)->assertJsonPath('errors.hours', ['SIZE']);
    $night = weekHours();
    $night[0] = ['weekday' => 0, 'is_closed' => false, 'opens_at' => '18:00', 'closes_at' => '02:00']; // open past midnight
    $this->putJson("$base/$s/hours", ['hours' => $night], $h)->assertOk()->assertJsonPath('data.0.closes_at', '02:00');
});

it('returns translations on request for editors', function () {
    [$b, , $t] = makeBusiness('approved');
    $s = $this->postJson("/api/v1/vendor/businesses/{$b->uuid}/stores", storePayload(), bearer($t))->json('data.uuid');
    $this->getJson("/api/v1/vendor/businesses/{$b->uuid}/stores/$s?include_translations=1", bearer($t))
        ->assertJsonPath('data.name', fn ($v) => $v == ['ps' => 'د کابل څانګه', 'en' => 'Kabul Branch']);
});

it('cannot reopen a closed store or add stores to a suspended business', function () {
    [$b, , $t] = makeBusiness('approved');
    $h = bearer($t);
    $base = "/api/v1/vendor/businesses/{$b->uuid}/stores";
    $s = $this->postJson($base, storePayload(), $h)->json('data.uuid');
    $this->patchJson("$base/$s", ['status' => 'closed'], $h)->assertOk();
    $this->patchJson("$base/$s", ['status' => 'draft'], $h)->assertStatus(409)->assertJsonPath('code', 'STORE_CLOSED');

    DB::table('businesses')->where('id', $b->id)->update(['status' => 'suspended', 'status_reason' => 'x']);
    $this->postJson($base, storePayload(), $h)->assertStatus(409)->assertJsonPath('code', 'BUSINESS_NOT_ELIGIBLE');
});
