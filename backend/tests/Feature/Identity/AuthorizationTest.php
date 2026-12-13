<?php

// Acceptance scenario 22 (identity endpoints): unauthorized access is refused, and
// another user's resources return 404 (never 403), so their existence is not revealed.

use App\Modules\Identity\Models\DeviceSession;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

function address(string $token, array $over = []): string
{
    return test()->postJson('/api/v1/me/addresses', array_merge([
        'recipient_name' => 'Ahmad', 'recipient_phone' => '0700000000', 'province_code' => 'AF-KAB',
        'landmark' => 'Near the blue mosque', 'location' => ['lat' => 34.5553, 'lng' => 69.2075],
    ], $over), bearer($token))->assertCreated()->json('data.uuid');
}

it('requires authentication on every protected identity endpoint', function (string $method, string $uri) {
    $this->json($method, $uri)
        ->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'UNAUTHENTICATED')
        ->assertJsonStructure(['type', 'title', 'status', 'code', 'trace_id']);
})->group('scenario-22')->with([
    ['GET', '/api/v1/me'], ['PATCH', '/api/v1/me'], ['POST', '/api/v1/auth/logout'], ['POST', '/api/v1/auth/logout-all'],
    ['GET', '/api/v1/me/addresses'], ['POST', '/api/v1/me/addresses'],
    ['GET', '/api/v1/me/addresses/0190d7a8-0000-7000-8000-000000000000'],
    ['GET', '/api/v1/me/sessions'], ['DELETE', '/api/v1/me/sessions/0190d7a8-0000-7000-8000-000000000000'],
    ['POST', '/api/v1/me/push-tokens'], ['POST', '/api/v1/me/phone/otp'], ['POST', '/api/v1/me/phone'],
]);

it('rejects a garbage bearer token', function () {
    $this->getJson('/api/v1/me', bearer('1|not-a-real-token'))->assertStatus(401);
});

it('returns 404 for another user\'s address on read, update and delete', function () {
    $alice = User::factory()->withRole('customer')->create();
    $bob = User::factory()->withRole('customer')->create();
    $aliceAddr = address(tokenFor($alice));
    $bobToken = tokenFor($bob);

    $this->getJson("/api/v1/me/addresses/$aliceAddr", bearer($bobToken))->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
    $this->patchJson("/api/v1/me/addresses/$aliceAddr", ['landmark' => 'hijacked'], bearer($bobToken))->assertStatus(404);
    $this->deleteJson("/api/v1/me/addresses/$aliceAddr", [], bearer($bobToken))->assertStatus(404);
    $this->getJson('/api/v1/me/addresses', bearer($bobToken))->assertOk()->assertJsonCount(0, 'data');

    expect(DB::table('user_addresses')->where('uuid', $aliceAddr)->value('landmark'))->toBe('Near the blue mosque');
})->group('scenario-22');

it('returns 404 for a malformed uuid instead of a server error', function () {
    $token = tokenFor(User::factory()->withRole('customer')->create());
    $this->getJson('/api/v1/me/addresses/not-a-uuid', bearer($token))->assertStatus(404);
    $this->deleteJson('/api/v1/me/sessions/1', [], bearer($token))->assertStatus(404);
});

it('returns 404 when revoking another user\'s device session', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $aliceToken = tokenFor($alice);
    $aliceSession = DeviceSession::query()->where('user_id', $alice->id)->sole();

    $this->deleteJson("/api/v1/me/sessions/{$aliceSession->uuid}", [], bearer(tokenFor($bob)))->assertStatus(404);
    $this->getJson('/api/v1/me', bearer($aliceToken))->assertOk();
});

it('blocks tokens from other apps on customer-only endpoints', function () {
    $driver = User::factory()->create();
    platformDriver($driver);
    $this->getJson('/api/v1/me/addresses', bearer(tokenFor($driver, 'driver')))
        ->assertStatus(403)->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');
    // ...but shared endpoints work
    $this->getJson('/api/v1/me', bearer(tokenFor($driver, 'driver')))->assertOk();
})->group('scenario-22');

it('refuses a valid token once the account is suspended', function () {
    $user = User::factory()->create();
    $token = tokenFor($user);
    $user->forceFill(['status' => 'suspended'])->save();

    $this->getJson('/api/v1/me', bearer($token))->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_SUSPENDED');
});

it('refuses a token after the account is deleted', function () {
    $user = User::factory()->create();
    $token = tokenFor($user);
    $user->delete();

    $this->getJson('/api/v1/me', bearer($token))->assertStatus(401);
});

it('refuses an expired token', function () {
    $token = tokenFor(User::factory()->create(), 'web_customer'); // 30 days
    $this->travel(31)->days();
    $this->getJson('/api/v1/me', bearer($token))->assertStatus(401);
});

it('logs out the current device only', function () {
    $user = User::factory()->create();
    $a = tokenFor($user);
    $b = tokenFor($user);

    $this->postJson('/api/v1/auth/logout', [], bearer($a))->assertNoContent();
    app('auth')->forgetGuards();

    $this->getJson('/api/v1/me', bearer($a))->assertStatus(401);
    $this->getJson('/api/v1/me', bearer($b))->assertOk();
    expect(DeviceSession::query()->whereNotNull('revoked_at')->count())->toBe(1);
});

it('logs out every device', function () {
    $user = User::factory()->create();
    $a = tokenFor($user);
    $b = tokenFor($user);

    $this->postJson('/api/v1/auth/logout-all', [], bearer($a))->assertNoContent();
    app('auth')->forgetGuards();

    $this->getJson('/api/v1/me', bearer($a))->assertStatus(401);
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/me', bearer($b))->assertStatus(401);
});

it('lists my sessions, marks the current one, and revokes another', function () {
    $user = User::factory()->create();
    $a = tokenFor($user);
    tokenFor($user);

    $list = $this->getJson('/api/v1/me/sessions', bearer($a))->assertOk()->assertJsonCount(2, 'data')->json('data');
    $current = collect($list)->firstWhere('is_current', true);
    $other = collect($list)->firstWhere('is_current', false);
    expect($current)->not->toBeNull()->and($list[0])->not->toHaveKey('id');

    $this->deleteJson("/api/v1/me/sessions/{$other['uuid']}", [], bearer($a))->assertNoContent();
    $this->getJson('/api/v1/me/sessions', bearer($a))->assertJsonCount(1, 'data');
});

it('never exposes internal ids or secrets in /me', function () {
    $user = User::factory()->create();
    $user->forceFill(['password' => 'Secret-password-1', 'two_factor_secret' => 'ABCDEFGHIJKLMNOP'])->save();
    $res = $this->getJson('/api/v1/me', bearer(tokenFor($user)))->assertOk();
    $json = $res->getContent();

    // Only whether a password is set (vendor owners and managers need one), never the password or its hash.
    expect(array_keys($res->json('data')))->not->toContain('password')
        ->and($res->json('data.has_password'))->toBeTrue()
        ->and(str_replace('"has_password":true', '', $json))->not->toContain('password')
        ->and($json)->not->toContain((string) $user->getAuthPassword())->not->toContain('$argon')->not->toContain('$2y$');
    expect($json)->not->toContain('"id"')->not->toContain('two_factor')->not->toContain('ABCDEFGHIJKLMNOP');
});
