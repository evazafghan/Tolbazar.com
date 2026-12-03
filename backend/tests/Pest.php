<?php

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Shared\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit', 'Arch');

/** Issues a real Sanctum token + device session for $user in $app. */
function tokenFor(User $user, string $app = 'customer'): string
{
    return app(TokenIssuer::class)->issue($user, $app, ['name' => 'test device', 'platform' => 'android'], Request::create('/'))['token'];
}

function bearer(string $token): array
{
    return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
}

/** The OTP code from the last SMS sent to $phone (array SMS driver, tests only). */
function lastOtp(string $phone): ?string
{
    $msg = app(SmsSender::class)->lastTo($phone);

    return $msg && preg_match('/(?<!\d)(\d{6})(?!\d)/', $msg, $m) ? $m[1] : null;
}

function device(string $app = 'customer'): array
{
    return ['app' => $app, 'name' => 'Pixel', 'platform' => 'android'];
}
