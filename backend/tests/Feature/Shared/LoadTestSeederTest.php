<?php

use Database\Seeders\LoadTestSeeder;
use Illuminate\Support\Facades\Storage;

/** Points the seeder's database-name check at $name (the connection itself stays on the test database). */
function loadTestDatabaseName(string $name): void
{
    config(['database.connections.'.config('database.default').'.database' => $name]);
}

it('refuses any database not named *_e2e or *_load, and production', function () {
    expect(fn () => $this->seed(LoadTestSeeder::class))->toThrow(RuntimeException::class, 'tolbazar_test');

    loadTestDatabaseName('tolbazar_load');
    app()->detectEnvironment(fn () => 'production');
    expect(fn () => $this->seed(LoadTestSeeder::class))->toThrow(RuntimeException::class);
});

it('writes working customer tokens, buyable offers and live auctions for k6', function () {
    Storage::fake('media');
    loadTestDatabaseName('tolbazar_load');
    $out = tempnam(sys_get_temp_dir(), 'loadtest');
    config(['tolbazar.test_data.loadtest_out' => $out, 'tolbazar.test_data.loadtest_users' => 3]);

    try {
        $this->seed(LoadTestSeeder::class);
        $data = json_decode((string) file_get_contents($out), true);
    } finally {
        @unlink($out);
    }

    expect($data['users'])->toHaveCount(3)->and($data['offers'])->not->toBeEmpty()->and($data['auctions'])->not->toBeEmpty();
    $u = $data['users'][0];
    $this->getJson('/api/v1/me', bearer($u['token']))->assertOk();
    // Every listed offer goes into a cart (no enquiry-only listings), and the customer's address quotes with pickup.
    foreach ($data['offers'] as $o) {
        $this->putJson("/api/v1/cart/items/{$o['offer']}", ['qty' => 1], bearer($u['token']))->assertSuccessful();
    }
    $this->getJson("/api/v1/auctions/{$data['auctions'][0]}", bearer($u['token']))->assertOk()->assertJsonPath('data.status', 'live');
});
