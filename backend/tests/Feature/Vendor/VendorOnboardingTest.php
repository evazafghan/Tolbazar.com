<?php

// Acceptance scenario 2: a vendor registers and is approved.

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('documents'));

function businessPayload(array $over = []): array
{
    return array_merge([
        'legal_name' => 'Rahimi Brothers Trading',
        'display_name' => ['ps' => 'رحیمي ورونه', 'fa' => 'برادران رحیمی', 'en' => 'Rahimi Brothers'],
        'type' => 'company', 'licence_number' => 'AISA-12345', 'tax_number' => 'TIN-998877',
        'phone' => '0799000000', 'province_code' => 'AF-KAB', 'address_text' => 'Mandawi, Kabul',
    ], $over);
}

it('takes a vendor from sign-up to approval (scenario 2)', function () {
    // 1. A new person signs in to the vendor app with an SMS code
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0799000000'])->assertStatus(202);
    $token = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '0799000000', 'code' => lastOtp('+93799000000'), 'device' => device('vendor')])
        ->assertStatus(201)->json('data.token');
    $h = bearer($token);

    // 2. They must set a password before applying (owners sign in with password + code)
    $this->getJson('/api/v1/me', $h)->assertJsonPath('data.has_password', false);
    $this->postJson('/api/v1/vendor/businesses', businessPayload(), $h)->assertStatus(422)->assertJsonPath('code', 'PASSWORD_REQUIRED');
    $this->putJson('/api/v1/me/password', ['password' => 'Strong-pass-2026', 'password_confirmation' => 'Strong-pass-2026'], $h)->assertNoContent();
    recordFixture('vendor-me', $this->getJson('/api/v1/me', $h)->assertJsonPath('data.has_password', true));

    // 3. Apply → draft
    $b = $this->postJson('/api/v1/vendor/businesses', businessPayload(), $h + ['Accept-Language' => 'fa-AF'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.my_role', 'owner')
        ->assertJsonPath('data.display_name', 'برادران رحیمی')
        ->assertJsonPath('data.tax_number_last4', '8877')
        ->json('data.uuid');
    expect(DB::table('businesses')->where('uuid', $b)->value('tax_number'))->not->toContain('TIN-998877'); // encrypted at rest

    // 4. Can't submit without a document
    $this->postJson("/api/v1/vendor/businesses/$b/submit", [], $h)->assertStatus(422)->assertJsonPath('code', 'BUSINESS_DOCUMENTS_REQUIRED');

    // 5. Upload licence, submit
    $doc = $this->post("/api/v1/vendor/businesses/$b/documents", ['type' => 'business_licence', 'file' => fakePdf()], $h)
        ->assertCreated()->assertJsonPath('data.mime_type', 'application/pdf')->assertJsonPath('data.status', 'pending')->json('data.uuid');
    $this->postJson("/api/v1/vendor/businesses/$b/submit", [], $h)->assertOk()->assertJsonPath('data.status', 'pending_review');
    recordFixture('vendor-documents', $this->getJson("/api/v1/vendor/businesses/$b/documents", $h)->assertOk()->assertJsonPath('data.0.uuid', $doc));

    // Legal details are now locked
    $this->patchJson("/api/v1/vendor/businesses/$b", ['legal_name' => 'Other Name'], $h)->assertStatus(409)->assertJsonPath('code', 'BUSINESS_LEGAL_FIELDS_LOCKED');
    $this->patchJson("/api/v1/vendor/businesses/$b", ['address_text' => 'New address'], $h)->assertOk();

    // 6. Admin reviews: sees it in the queue, opens the document, approves
    $admin = bearer(adminToken('admin_ops'));
    recordFixture('admin-businesses', $this->getJson('/api/v1/admin/businesses', $admin)->assertOk()->assertJsonPath('data.0.uuid', $b));
    recordFixture('admin-business', $this->getJson("/api/v1/admin/businesses/$b", $admin)->assertOk()->assertJsonPath('data.documents.0.uuid', $doc));
    $this->get("/api/v1/admin/businesses/$b/documents/$doc/file", $admin)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->postJson("/api/v1/admin/businesses/$b/documents/$doc/review", ['status' => 'approved'], $admin)->assertOk();
    $this->postJson("/api/v1/admin/businesses/$b/approve", [], $admin)->assertOk()->assertJsonPath('data.status', 'approved');

    // 7. Vendor sees approval; event + audit recorded
    recordFixture('vendor-business', $this->getJson("/api/v1/vendor/businesses/$b", $h)->assertJsonPath('data.status', 'approved')->assertJsonPath('data.approved_at', fn ($v) => $v !== null));
    recordFixture('vendor-businesses', $this->getJson('/api/v1/vendor/businesses', $h)->assertOk()->assertJsonPath('data.0.my_role', 'owner'));
    expect(DB::table('outbox_events')->where('event', 'vendor.business_approved')->where('aggregate_id', $b)->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('action', 'admin.vendor.business_approved')->count())->toBe(1);
})->group('scenario-2');

it('rejects with a reason, lets the owner fix and resubmit', function () {
    [$b, , $t] = makeBusiness('draft');
    $h = bearer($t);
    Storage::fake('documents');
    $this->post("/api/v1/vendor/businesses/{$b->uuid}/documents", ['type' => 'national_id', 'file' => fakePdf()], $h)->assertCreated();
    $this->postJson("/api/v1/vendor/businesses/{$b->uuid}/submit", [], $h)->assertOk();

    $admin = bearer(adminToken());
    $this->postJson("/api/v1/admin/businesses/{$b->uuid}/reject", [], $admin)->assertStatus(422)->assertJsonPath('errors.reason', ['REQUIRED']);
    $this->postJson("/api/v1/admin/businesses/{$b->uuid}/reject", ['reason' => 'Licence is unreadable'], $admin)
        ->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.status_reason', 'Licence is unreadable');

    $this->patchJson("/api/v1/vendor/businesses/{$b->uuid}", ['licence_number' => 'NEW-1'], $h)->assertOk(); // unlocked again
    $this->postJson("/api/v1/vendor/businesses/{$b->uuid}/submit", [], $h)->assertOk()->assertJsonPath('data.status', 'pending_review')->assertJsonPath('data.status_reason', null);
});

it('enforces the status machine', function () {
    $admin = bearer(adminToken());
    [$draft] = makeBusiness('draft');
    $this->postJson("/api/v1/admin/businesses/{$draft->uuid}/approve", [], $admin)->assertStatus(409)->assertJsonPath('code', 'BUSINESS_INVALID_TRANSITION');

    [$approved, , $t] = makeBusiness('approved');
    $this->postJson("/api/v1/vendor/businesses/{$approved->uuid}/submit", [], bearer($t))->assertStatus(409);
    $this->postJson("/api/v1/admin/businesses/{$approved->uuid}/reinstate", [], $admin)->assertStatus(409);
    $this->postJson("/api/v1/admin/businesses/{$approved->uuid}/suspend", ['reason' => 'Fraud reports'], $admin)->assertOk()->assertJsonPath('data.status', 'suspended');
    $this->postJson("/api/v1/admin/businesses/{$approved->uuid}/approve", [], $admin)->assertStatus(409);
    $this->postJson("/api/v1/admin/businesses/{$approved->uuid}/reinstate", [], $admin)->assertOk()->assertJsonPath('data.status', 'approved');
});

it('restricts admin review to admins holding businesses.review', function () {
    [$b] = makeBusiness('pending_review');
    $this->postJson("/api/v1/admin/businesses/{$b->uuid}/approve", [], bearer(adminToken('admin_support')))->assertStatus(403);
    $this->getJson('/api/v1/admin/businesses', bearer(tokenFor(User::factory()->withRole('customer')->create())))
        ->assertStatus(403)->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');
    $this->getJson('/api/v1/admin/businesses')->assertStatus(401);
    $this->postJson("/api/v1/admin/businesses/{$b->uuid}/approve", [], bearer(adminToken('admin_super')))->assertOk();
});

it('accepts only real PDF/image documents, by content not by name', function () {
    [$b, , $t] = makeBusiness();
    $fake = realUpload('licence.pdf', '<?php echo "not a pdf"; ?>');
    $this->post("/api/v1/vendor/businesses/{$b->uuid}/documents", ['type' => 'business_licence', 'file' => $fake], bearer($t) + ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonPath('errors.file', ['MIMETYPES']);

    $img = imagecreatetruecolor(20, 20);
    ob_start();
    imagepng($img);
    $png = realUpload('id.png', ob_get_clean());
    $this->post("/api/v1/vendor/businesses/{$b->uuid}/documents", ['type' => 'national_id', 'file' => $png], bearer($t))->assertCreated();
    Storage::disk('documents')->assertExists(DB::table('business_documents')->value('path'));
});

it('requires password + SMS code for owners in the vendor app', function () {
    [$b, $owner] = makeBusiness('approved');

    // SMS-only login is refused for an owner
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $owner->phone]);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => $owner->phone, 'code' => lastOtp($owner->phone), 'device' => device('vendor')])
        ->assertStatus(403)->assertJsonPath('code', 'PASSWORD_LOGIN_REQUIRED');

    // Password → SMS second factor → vendor token
    $this->travel(61)->seconds();
    $res = $this->postJson('/api/v1/auth/password/login', ['login' => $owner->phone, 'password' => 'Owner-pass-123', 'device' => device('vendor')])
        ->assertOk()->assertJsonPath('data.method', 'sms');
    recordFixture('two-factor-challenge', $res);
    $challenge = $res->json('data.challenge_id');
    $token = $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $challenge, 'code' => lastOtp($owner->phone)])
        ->assertOk()->json('data.token');

    $this->getJson('/api/v1/vendor/businesses', bearer($token))->assertOk()->assertJsonPath('data.0.uuid', $b->uuid);
});

it('limits businesses per owner', function () {
    [, $owner, $t] = makeBusiness();
    makeBusiness(owner: $owner);
    makeBusiness(owner: $owner);
    $this->postJson('/api/v1/vendor/businesses', businessPayload(), bearer($t))->assertStatus(422)->assertJsonPath('code', 'BUSINESS_LIMIT_REACHED');
});
