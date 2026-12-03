<?php

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->g = new Google2FA;
    $this->secret = $this->g->generateSecretKey(32);
    $this->admin = User::factory()->withRole('admin_ops')->create(['email' => 'ops@example.test']);
    $this->admin->forceFill(['password' => 'Correct-horse-9', 'two_factor_secret' => $this->secret, 'two_factor_confirmed_at' => now()])->save();
});

function adminLogin(string $login, string $password = 'Correct-horse-9')
{
    return test()->postJson('/api/v1/auth/password/login', ['login' => $login, 'password' => $password, 'device' => device('web_admin')]);
}

it('logs an admin in with password then TOTP, issuing an admin-only 12h token', function () {
    $challenge = adminLogin('ops@example.test')->assertOk()->assertJsonPath('data.method', 'totp')->json('data.challenge_id');

    $res = $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $challenge, 'code' => $this->g->getCurrentOtp($this->secret)])
        ->assertOk()->assertJsonPath('data.user.roles', ['admin_ops']);

    $token = $this->admin->tokens()->sole();
    expect($token->abilities)->toBe(['admin:*'])
        ->and(now()->diffInHours($token->expires_at))->toBeGreaterThan(11.9)->toBeLessThan(12.1);

    // admin token cannot use customer-only endpoints
    $this->getJson('/api/v1/me/addresses', bearer($res->json('data.token')))->assertStatus(403);
});

it('accepts the phone number as login too', function () {
    adminLogin($this->admin->phone)->assertOk();
});

it('gives the same error for a wrong password, unknown user, or non-admin', function () {
    adminLogin('ops@example.test', 'wrong')->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
    adminLogin('nobody@example.test')->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');

    $customer = User::factory()->withRole('customer')->create(['email' => 'c@example.test']);
    $customer->forceFill(['password' => 'Correct-horse-9'])->save();
    adminLogin('c@example.test')->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
});

it('rate-limits password guessing', function () {
    for ($i = 0; $i < 10; $i++) {
        adminLogin('ops@example.test', 'wrong'.$i)->assertStatus(401);
    }
    adminLogin('ops@example.test')->assertStatus(429)->assertHeader('Retry-After');
});

it('refuses admins without enrolled TOTP', function () {
    $this->admin->forceFill(['two_factor_confirmed_at' => null])->save();
    adminLogin('ops@example.test')->assertStatus(403)->assertJsonPath('code', 'TWO_FACTOR_NOT_ENROLLED');
});

it('rejects wrong TOTP codes and limits attempts per challenge', function () {
    $challenge = adminLogin('ops@example.test')->json('data.challenge_id');
    $good = $this->g->getCurrentOtp($this->secret);
    $bad = $good === '000000' ? '111111' : '000000';

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $challenge, 'code' => $bad])
            ->assertStatus(422)->assertJsonPath('code', 'TWO_FACTOR_INVALID');
    }
    $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $challenge, 'code' => $good])
        ->assertStatus(429)->assertJsonPath('code', 'TWO_FACTOR_ATTEMPTS_EXCEEDED');
});

it('rejects a replayed TOTP code and a reused challenge', function () {
    $code = $this->g->getCurrentOtp($this->secret);
    $c1 = adminLogin('ops@example.test')->json('data.challenge_id');
    $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $c1, 'code' => $code])->assertOk();

    $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $c1, 'code' => $code])
        ->assertStatus(422)->assertJsonPath('code', 'CHALLENGE_EXPIRED');

    $c2 = adminLogin('ops@example.test')->json('data.challenge_id');
    $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $c2, 'code' => $code])
        ->assertStatus(422)->assertJsonPath('code', 'TWO_FACTOR_INVALID');
});

it('expires challenges', function () {
    $c = adminLogin('ops@example.test')->json('data.challenge_id');
    Cache::flush();
    $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $c, 'code' => $this->g->getCurrentOtp($this->secret)])
        ->assertStatus(422)->assertJsonPath('code', 'CHALLENGE_EXPIRED');
});

it('creates an admin from the CLI with TOTP enrolled', function () {
    $this->artisan('identity:create-admin', ['phone' => '0788888888', '--email' => 'root@example.test', '--role' => 'admin_super'])
        ->expectsOutputToContain('totp uri: otpauth://totp/')
        ->assertSuccessful();

    $u = User::query()->where('phone', '+93788888888')->sole();
    expect($u->hasRole('admin_super'))->toBeTrue()->and($u->hasTwoFactor())->toBeTrue()
        ->and($u->getRawOriginal('two_factor_secret'))->not->toBe($u->two_factor_secret); // encrypted at rest

    $this->artisan('identity:create-admin', ['phone' => '0788888887', '--role' => 'customer'])->assertFailed();
});
