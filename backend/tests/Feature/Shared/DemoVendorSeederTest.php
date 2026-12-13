<?php

use App\Modules\Identity\Models\User;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoVendorSeeder;
use Illuminate\Support\Facades\Storage;

it('refuses to run in production', function () {
    app()->detectEnvironment(fn () => 'production');
    // Called directly: `db:seed` itself stops at its production confirmation before the seeder runs.
    expect(fn () => app(DemoVendorSeeder::class)->run())->toThrow(RuntimeException::class, 'never run in production');
});

it('needs the demo catalogue first', function () {
    expect(fn () => $this->seed(DemoVendorSeeder::class))->toThrow(RuntimeException::class, 'DemoCatalogSeeder');
});

it('gives the vendor website tests an owner with a password, a staff member and an invited manager', function () {
    Storage::fake('media');
    $this->seed(DemoCatalogSeeder::class);
    $this->seed(DemoVendorSeeder::class);
    $this->seed(DemoVendorSeeder::class); // idempotent

    // Owner: password, then an SMS second factor (VENDOR_WEB.md §2.1)
    $challenge = $this->postJson('/api/v1/auth/password/login', ['login' => DemoVendorSeeder::OWNER_PHONES[0], 'password' => DemoVendorSeeder::PASSWORD, 'device' => device('web_vendor')])
        ->assertOk()->assertJsonPath('data.method', 'sms')->json('data.challenge_id');
    $owner = $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $challenge, 'code' => lastOtp(DemoVendorSeeder::OWNER_PHONES[0])])
        ->assertOk()->json('data.token');
    $business = $this->getJson('/api/v1/vendor/businesses', bearer($owner))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.my_role', 'owner')->assertJsonPath('data.0.status', 'approved')->json('data.0.uuid');

    // Staff: SMS code only; same business
    $this->postJson('/api/v1/auth/otp/request', ['phone' => DemoVendorSeeder::STAFF_PHONE])->assertStatus(202);
    $staff = $this->postJson('/api/v1/auth/otp/verify', ['phone' => DemoVendorSeeder::STAFF_PHONE, 'code' => lastOtp(DemoVendorSeeder::STAFF_PHONE), 'device' => device('web_vendor')])
        ->assertOk()->json('data.token');
    $this->getJson('/api/v1/vendor/businesses', bearer($staff))->assertJsonPath('data.0.uuid', $business)->assertJsonPath('data.0.my_role', 'staff');

    // Invited manager: one invitation to that business
    $invited = tokenFor(User::query()->where('phone', DemoVendorSeeder::INVITED_MANAGER_PHONE)->sole(), 'web_vendor', 'otp');
    $this->getJson('/api/v1/vendor/invitations', bearer($invited))->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.role', 'manager')->assertJsonPath('data.0.business.uuid', $business);
});
