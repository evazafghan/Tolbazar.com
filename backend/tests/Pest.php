<?php

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Shared\Sms\SmsSender;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit', 'Arch');

/** Issues a real Sanctum token + device session for $user in $app. */
function tokenFor(User $user, string $app = 'customer', ?string $method = null): string
{
    $method ??= in_array('password', config("tolbazar.apps.$app.login"), true) ? 'password' : 'otp';

    return app(TokenIssuer::class)->issue($user, $app, ['name' => 'test device', 'platform' => 'android'], Request::create('/'), $method)['token'];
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

/** TEST ONLY: an approved-or-other business with an owner (password set) and a token for the vendor app. */
function makeBusiness(string $status = 'draft', ?User $owner = null): array
{
    $owner ??= User::factory()->withRole('customer')->create();
    if ($owner->password === null) {
        $owner->forceFill(['password' => 'Owner-pass-123'])->save();
    }
    $b = new Business([
        'legal_name' => 'Test Traders '.Str::random(4), 'display_name' => ['ps' => 'ازمویښتي پلورنځی', 'en' => 'Test Shop'],
        'type' => 'sole_trader', 'phone' => '+93700000000', 'province_id' => 1,
    ]);
    $b->owner_user_id = $owner->id;
    $b->status = $status;
    if ($status === 'approved') {
        $b->approved_at = now();
    }
    if (in_array($status, ['rejected', 'suspended'], true)) {
        $b->status_reason = 'test';
    }
    $b->save();
    BusinessMember::query()->create(['business_id' => $b->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);

    return [$b, $owner, tokenFor($owner, 'vendor', 'password')];
}

/** TEST ONLY: adds an active member with $role and returns [user, member, token]. */
function addMember(Business $b, string $role): array
{
    $u = User::factory()->withRole('customer')->create();
    $u->forceFill(['password' => 'Member-pass-123'])->save();
    $m = BusinessMember::query()->create(['business_id' => $b->id, 'user_id' => $u->id, 'role' => $role, 'status' => 'active', 'joined_at' => now()]);

    return [$u, $m, tokenFor($u, 'vendor', 'password')];
}

function storePayload(array $over = []): array
{
    return array_merge([
        'name' => ['ps' => 'د کابل څانګه', 'en' => 'Kabul Branch'],
        'slug' => 'kabul-branch-'.strtolower(Str::random(5)),
        'phone' => '0700000001', 'province_code' => 'AF-KAB', 'address_text' => 'Shahr-e Naw, near the park',
        'location' => ['lat' => 34.53, 'lng' => 69.17],
    ], $over);
}

function weekHours(): array
{
    return array_map(fn ($d) => $d === 6
        ? ['weekday' => 6, 'is_closed' => true]
        : ['weekday' => $d, 'is_closed' => false, 'opens_at' => '08:00', 'closes_at' => '20:00'], range(0, 6));
}

function adminToken(string $role = 'admin_ops'): string
{
    $admin = User::factory()->withRole($role)->create();

    return tokenFor($admin, 'web_admin');
}

/**
 * A real uploaded file (not UploadedFile::fake(), whose MIME type is guessed from the
 * file name), so tests exercise content-based MIME detection.
 */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function fakePdf(string $name = 'licence.pdf'): UploadedFile
{
    return realUpload($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}
