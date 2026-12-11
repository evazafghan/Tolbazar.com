<?php

use Database\Seeders\MobileE2ESeeder;
use Illuminate\Support\Facades\Storage;

function mobileE2EDatabaseName(string $name): void
{
    config(['database.connections.'.config('database.default').'.database' => $name]);
}

it('refuses any database not named *_e2e, and production', function () {
    expect(fn () => $this->seed(MobileE2ESeeder::class))->toThrow(RuntimeException::class, 'tolbazar_test');

    mobileE2EDatabaseName('tolbazar_mobile_e2e');
    app()->detectEnvironment(fn () => 'production');
    expect(fn () => $this->seed(MobileE2ESeeder::class))->toThrow(RuntimeException::class);
});

it('gives the integration tests a customer, a store owner and a driver who can complete a TolBazar delivery', function () {
    Storage::fake('media');
    mobileE2EDatabaseName('tolbazar_mobile_e2e');
    $out = tempnam(sys_get_temp_dir(), 'mobile-e2e');
    config(['tolbazar.test_data.mobile_e2e_out' => $out]);
    try {
        $this->seed(MobileE2ESeeder::class);
        $d = json_decode((string) file_get_contents($out), true);
    } finally {
        @unlink($out);
    }

    // The same steps mobile/apps/driver/integration_test/live_api_test.dart takes before the app starts.
    $c = bearer($d['customer']['token']);
    $this->putJson("/api/v1/cart/items/{$d['offer']}", ['qty' => 1], $c)->assertSuccessful();
    $q = $this->postJson('/api/v1/checkout/quote', ['address_id' => $d['customer']['address'],
        'fulfillment' => [['store' => $d['store'], 'method' => 'platform_delivery']]], $c)->assertOk()->json('data');
    expect($q['placeable'])->toBeTrue();
    $order = $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], $c + idem())->assertCreated()->json('data');
    $vo = $order['vendor_orders'][0]['uuid'];
    foreach (['accept', 'preparing', 'ready'] as $step) {
        $this->postJson("/api/v1/vendor/businesses/{$d['vendor']['business']}/orders/$vo/$step", [], bearer($d['vendor']['token']))->assertOk();
    }

    $driver = bearer($d['driver']['token']);
    $this->postJson('/api/v1/driver/locations', ['points' => [['lat' => 34.533, 'lng' => 69.165, 'recorded_at' => now()->toIso8601String()]]], $driver)->assertSuccessful();
    $this->postJson('/api/v1/driver/availability', ['online' => true], $driver)->assertSuccessful();
    dispatchOutbox();
    $this->artisan('delivery:dispatch')->assertSuccessful();
    $this->getJson('/api/v1/driver/offers', $driver)->assertOk()->assertJsonCount(1, 'data');
});
