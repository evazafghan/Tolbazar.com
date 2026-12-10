<?php

// Acceptance scenario 1: a customer registers and verifies a phone number.

use App\Modules\Identity\Models\OtpCode;
use App\Modules\Identity\Models\User;
use App\Modules\Shared\Sms\SmsSender;
use Illuminate\Support\Facades\DB;

const PHONE = '+93701234567';

it('registers a new customer with phone + SMS code', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0701234567', 'purpose' => 'register'])
        ->assertStatus(202)
        ->assertJsonPath('data.expires_in', 300)
        ->assertJsonPath('data.resend_after', 60);

    $code = lastOtp(PHONE);
    expect($code)->toMatch('/^\d{6}$/');

    $res = $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $code, 'device' => device()], ['Accept-Language' => 'ps-AF'])
        ->assertStatus(201)
        ->assertJsonPath('data.is_new_user', true)
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.phone', PHONE)
        ->assertJsonPath('data.user.locale', 'ps-AF')
        ->assertJsonPath('data.user.roles', ['customer']);

    $user = User::query()->where('phone', PHONE)->firstOrFail();
    expect($user->phone_verified_at)->not->toBeNull()
        ->and($res->json('data.user'))->not->toHaveKey('id')
        ->and($res->json('data.user.uuid'))->toBe($user->uuid)
        ->and(substr($user->uuid, 14, 1))->toBe('7'); // UUIDv7

    // Integration event + audit written in the same transaction
    expect(DB::table('outbox_events')->where('event', 'identity.user_registered')->where('aggregate_id', $user->uuid)->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('action', 'user.registered')->where('subject_id', $user->id)->count())->toBe(1);

    // The token works
    $this->getJson('/api/v1/me', bearer($res->json('data.token')))
        ->assertOk()->assertJsonPath('data.uuid', $user->uuid);
})->group('scenario-1');

it('logs an existing user in without creating a second account', function () {
    $user = User::factory()->withRole('customer')->create(['phone' => PHONE]);

    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])->assertStatus(202);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => lastOtp(PHONE), 'device' => device()])
        ->assertOk()
        ->assertJsonPath('data.is_new_user', false)
        ->assertJsonPath('data.user.uuid', $user->uuid);

    expect(User::query()->where('phone', PHONE)->count())->toBe(1)
        ->and(DB::table('outbox_events')->where('event', 'identity.user_registered')->count())->toBe(0);
});

it('normalizes Afghan number formats including Persian digits', function (string $input) {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $input])->assertStatus(202);
    expect(lastOtp(PHONE))->not->toBeNull();
})->with(['+93701234567', '0701234567', '701234567', '0093701234567', '93701234567', '+93 70 123 4567', '۰۷۰۱۲۳۴۵۶۷', '٠٧٠١٢٣٤٥٦٧']);

it('rejects invalid phone numbers with a stable code', function (string $input) {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $input])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'VALIDATION_FAILED')
        ->assertJsonPath('errors.phone', ['PHONE_INVALID']);
})->with(['0201234567', '+14155550123', '12345', 'abc', '07012345678']);

it('never stores the plaintext code', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])->assertStatus(202);
    $code = lastOtp(PHONE);
    $row = OtpCode::query()->where('phone', PHONE)->sole();

    expect($row->code_hash)->not->toContain($code)->and(strlen($row->code_hash))->toBe(64);
});

it('returns the same response for registered and unknown phones', function () {
    User::factory()->create(['phone' => '+93791111111']);

    $a = $this->postJson('/api/v1/auth/otp/request', ['phone' => '+93791111111'])->assertStatus(202)->json();
    $b = $this->postJson('/api/v1/auth/otp/request', ['phone' => '+93792222222'])->assertStatus(202)->json();
    expect($a)->toBe($b);
});

it('reports a wrong code with remaining attempts, then locks after 5 attempts', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE]);
    $good = lastOtp(PHONE);
    $bad = $good === '000000' ? '111111' : '000000';

    foreach ([4, 3, 2, 1] as $remaining) {
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $bad, 'device' => device()])
            ->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID')->assertJsonPath('attempts_remaining', $remaining);
    }
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $bad, 'device' => device()])
        ->assertStatus(429)->assertJsonPath('code', 'OTP_ATTEMPTS_EXCEEDED');

    // Even the right code is useless now.
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $good, 'device' => device()])
        ->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID');
    expect(User::query()->where('phone', PHONE)->exists())->toBeFalse();
});

it('rejects an expired code', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE]);
    $code = lastOtp(PHONE);
    $this->travel(301)->seconds();

    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $code, 'device' => device()])
        ->assertStatus(422)->assertJsonPath('code', 'OTP_EXPIRED');
});

it('accepts a code only once', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE]);
    $code = lastOtp(PHONE);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $code, 'device' => device()])->assertStatus(201);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $code, 'device' => device()])
        ->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID');
});

it('invalidates the previous code when a new one is requested', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE]);
    $first = lastOtp(PHONE);
    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])->assertStatus(202);
    $second = lastOtp(PHONE);

    if ($first !== $second) {
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $first, 'device' => device()])
            ->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID');
    }
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => $second, 'device' => device()])->assertStatus(201);
});

it('enforces the resend cooldown with Retry-After', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])->assertStatus(202);
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])
        ->assertStatus(429)
        ->assertJsonPath('code', 'OTP_RESEND_TOO_SOON')
        ->assertHeader('Retry-After');
});

it('caps codes per phone per hour', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])->assertStatus(202);
        $this->travel(61)->seconds();
    }
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])
        ->assertStatus(429)->assertJsonPath('code', 'OTP_LIMIT_REACHED');
});

it('caps codes per IP per hour across different phones', function () {
    config(['tolbazar.otp.max_per_ip_per_hour' => 3]);
    foreach (['+93700000001', '+93700000002', '+93700000003'] as $p) {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $p])->assertStatus(202);
    }
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '+93700000004'])
        ->assertStatus(429)->assertJsonPath('code', 'OTP_LIMIT_REACHED');
});

it('refuses login for a suspended account', function () {
    User::factory()->suspended()->create(['phone' => PHONE]);
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE])->assertStatus(202);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => lastOtp(PHONE), 'device' => device()])
        ->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_SUSPENDED');
});

it('only lets approved drivers sign in to the driver app', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE]);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => lastOtp(PHONE), 'device' => device('driver')])
        ->assertStatus(403)->assertJsonPath('code', 'DRIVER_NOT_APPROVED');

    $driver = User::factory()->create(['phone' => '+93780000000']);
    platformDriver($driver);
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $driver->phone]);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => $driver->phone, 'code' => lastOtp($driver->phone), 'device' => device('driver')])
        ->assertOk();
});

it('does not allow the admin app through SMS login', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE]);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => lastOtp(PHONE), 'device' => device('web_admin')])
        ->assertStatus(422)->assertJsonPath('errors', ['device.app' => ['IN']]);
});

it('localizes problem titles and sets Content-Language', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => 'x'], ['Accept-Language' => 'fa-AF'])
        ->assertStatus(422)
        ->assertHeader('Content-Language', 'fa-AF')
        ->assertJsonPath('title', 'برخی معلومات درست نیست.');

    $this->postJson('/api/v1/auth/otp/request', ['phone' => 'x'], ['Accept-Language' => 'en'])
        ->assertJsonPath('title', 'Some of the information is invalid.');

    // No Accept-Language (the test client sends "en-us" unless overridden) → platform default
    $this->postJson('/api/v1/auth/otp/request', ['phone' => 'x'], ['Accept-Language' => ''])
        ->assertHeader('Content-Language', 'ps-AF')
        ->assertJsonPath('title', 'ځینې معلومات سم نه دي.');
});

it('sends the SMS in the request language and registers the user with it', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => PHONE], ['Accept-Language' => 'fa-AF']);
    expect(app(SmsSender::class)->lastTo(PHONE))->toContain('کد ټول بازار');

    $this->postJson('/api/v1/auth/otp/verify', ['phone' => PHONE, 'code' => lastOtp(PHONE), 'device' => device()], ['Accept-Language' => 'fa-AF'])
        ->assertJsonPath('data.user.locale', 'fa-AF');
});
