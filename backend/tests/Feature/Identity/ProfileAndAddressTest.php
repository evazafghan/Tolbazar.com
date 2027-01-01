<?php

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function addr(array $over = []): array
{
    return array_merge([
        'label' => 'Home', 'recipient_name' => 'Ahmad', 'recipient_phone' => '0700000000', 'province_code' => 'AF-KAB',
        'landmark' => 'Behind Kart-e-Char hospital', 'location' => ['lat' => 34.5553, 'lng' => 69.2075],
    ], $over);
}

beforeEach(function () {
    $this->user = User::factory()->withRole('customer')->create();
    $this->h = bearer(tokenFor($this->user)) + ['Accept-Language' => 'ps-AF'];
});

it('updates name, locale and profile, with an audit entry', function () {
    $this->patchJson('/api/v1/me', ['name' => 'Zarghuna', 'locale' => 'en', 'profile' => ['gender' => 'female', 'birth_year' => 1995]], $this->h)
        ->assertOk()
        ->assertJsonPath('data.name', 'Zarghuna')
        ->assertJsonPath('data.locale', 'en')
        ->assertJsonPath('data.profile.gender', 'female')
        ->assertJsonPath('data.profile.birth_year', 1995);

    expect(DB::table('audit_logs')->where('action', 'user.profile_updated')->count())->toBe(1);
});

it('validates profile input with stable codes', function () {
    $this->patchJson('/api/v1/me', ['locale' => 'de', 'profile' => ['birth_year' => 1800]], $this->h)
        ->assertStatus(422)
        ->assertJsonPath('errors.locale', ['IN'])
        ->assertJsonPath('errors', fn ($e) => isset($e['profile.birth_year']));
});

it('refuses a birth year in the future, counted from today', function () {
    $year = (int) now('Asia/Kabul')->year;
    $this->patchJson('/api/v1/me', ['profile' => ['birth_year' => $year + 1]], $this->h)
        ->assertStatus(422)
        ->assertJsonPath('errors', ['profile.birth_year' => ['MAX']]);
    $this->patchJson('/api/v1/me', ['profile' => ['birth_year' => $year]], $this->h)->assertOk();
    $this->patchJson('/api/v1/me', ['profile' => ['birth_year' => 1899]], $this->h)
        ->assertStatus(422)
        ->assertJsonPath('errors', ['profile.birth_year' => ['MIN']]);
});

it('creates addresses with a map pin and landmark; first becomes default', function () {
    $first = $this->postJson('/api/v1/me/addresses', addr(), $this->h)
        ->assertCreated()
        ->assertJsonPath('data.is_default', true)
        ->assertJsonPath('data.province.code', 'AF-KAB')
        ->assertJsonPath('data.province.name', 'کابل')
        ->assertJsonPath('data.recipient_phone', '+93700000000')
        ->assertJsonPath('data.location', ['lat' => 34.5553, 'lng' => 69.2075])
        ->json('data');
    expect($first)->not->toHaveKey('id')->not->toHaveKey('user_id');

    $second = $this->postJson('/api/v1/me/addresses', addr(['label' => 'Work', 'is_default' => true]), $this->h)
        ->assertCreated()->assertJsonPath('data.is_default', true)->json('data.uuid');

    $list = $this->getJson('/api/v1/me/addresses', $this->h)->assertOk()->json('data');
    expect($list[0]['uuid'])->toBe($second)->and($list[1]['is_default'])->toBeFalse();
});

it('rejects locations outside Afghanistan and unknown provinces', function () {
    $this->postJson('/api/v1/me/addresses', addr(['location' => ['lat' => 51.5, 'lng' => -0.12]]), $this->h)
        ->assertStatus(422)
        ->assertJsonPath('errors', fn ($e) => isset($e['location.lat'], $e['location.lng']));

    $this->postJson('/api/v1/me/addresses', addr(['province_code' => 'AF-XXX']), $this->h)
        ->assertStatus(422)->assertJsonPath('errors.province_code', ['PROVINCE_INVALID']);

    $this->postJson('/api/v1/me/addresses', addr(['landmark' => '']), $this->h)
        ->assertStatus(422)->assertJsonPath('errors.landmark', ['REQUIRED']);
});

it('updates an address and moves the default', function () {
    $a = $this->postJson('/api/v1/me/addresses', addr(), $this->h)->json('data.uuid');
    $b = $this->postJson('/api/v1/me/addresses', addr(['label' => 'Shop']), $this->h)->json('data.uuid');

    $this->patchJson("/api/v1/me/addresses/$b", ['is_default' => true, 'landmark' => 'Opposite Herat bank', 'province_code' => 'AF-HER', 'location' => ['lat' => 34.35, 'lng' => 62.2]], $this->h)
        ->assertOk()
        ->assertJsonPath('data.is_default', true)
        ->assertJsonPath('data.province.code', 'AF-HER')
        ->assertJsonPath('data.location', ['lat' => 34.35, 'lng' => 62.2]);

    $this->getJson("/api/v1/me/addresses/$a", $this->h)->assertJsonPath('data.is_default', false);
});

it('promotes another address when the default is deleted', function () {
    $a = $this->postJson('/api/v1/me/addresses', addr(), $this->h)->json('data.uuid');
    $b = $this->postJson('/api/v1/me/addresses', addr(['label' => 'Shop']), $this->h)->json('data.uuid');

    $this->deleteJson("/api/v1/me/addresses/$a", [], $this->h)->assertNoContent();
    $this->getJson("/api/v1/me/addresses/$b", $this->h)->assertJsonPath('data.is_default', true);
    $this->getJson("/api/v1/me/addresses/$a", $this->h)->assertNotFound();
});

it('limits addresses per user', function () {
    for ($i = 0; $i < 20; $i++) {
        DB::table('user_addresses')->insert([
            'uuid' => (string) Str::uuid7(), 'user_id' => $this->user->id, 'recipient_name' => 'x',
            'recipient_phone' => '+93700000000', 'province_id' => 1, 'landmark' => 'somewhere',
            'location' => DB::raw("'SRID=4326;POINT(69.2 34.5)'::geography"),
        ]);
    }
    $this->postJson('/api/v1/me/addresses', addr(), $this->h)->assertStatus(422)->assertJsonPath('code', 'ADDRESS_LIMIT_REACHED');
});

it('changes phone number after verifying the new number', function () {
    $new = '+93799999999';
    $this->postJson('/api/v1/me/phone/otp', ['phone' => $new], $this->h)->assertStatus(202);
    $this->postJson('/api/v1/me/phone', ['phone' => $new, 'code' => lastOtp($new)], $this->h)
        ->assertOk()->assertJsonPath('data.phone', $new);

    expect(DB::table('audit_logs')->where('action', 'user.phone_changed')->count())->toBe(1)
        ->and(DB::table('outbox_events')->where('event', 'identity.phone_changed')->count())->toBe(1);
});

it('refuses to move to a phone owned by another account', function () {
    $other = User::factory()->create();
    $this->postJson('/api/v1/me/phone/otp', ['phone' => $other->phone], $this->h)
        ->assertStatus(409)->assertJsonPath('code', 'PHONE_IN_USE');
});

it('cannot use a login code to change phone', function () {
    $new = '+93799999998';
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $new])->assertStatus(202);
    $this->postJson('/api/v1/me/phone', ['phone' => $new, 'code' => lastOtp($new)], $this->h)
        ->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID');
});

it('registers push tokens against the current device session', function () {
    $this->postJson('/api/v1/me/push-tokens', ['token' => str_repeat('a', 40)], $this->h)->assertNoContent();
    $this->postJson('/api/v1/me/push-tokens', ['token' => str_repeat('a', 40)], $this->h)->assertNoContent();
    expect(DB::table('push_tokens')->count())->toBe(1);
});

it('lists provinces with localized names and supports ETag', function () {
    $res = $this->getJson('/api/v1/geo/provinces', ['Accept-Language' => 'en'])
        ->assertOk()->assertJsonCount(34, 'data')->assertJsonPath('data.0', ['code' => 'AF-KAB', 'name' => 'Kabul']);
    $etag = $res->headers->get('ETag');

    $this->getJson('/api/v1/geo/provinces', ['Accept-Language' => 'en', 'If-None-Match' => $etag])->assertStatus(304);
    $this->getJson('/api/v1/geo/provinces', ['Accept-Language' => 'ps-AF'])->assertJsonPath('data.0.name', 'کابل');
});
