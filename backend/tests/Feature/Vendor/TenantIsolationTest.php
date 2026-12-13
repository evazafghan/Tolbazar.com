<?php

// CLAUDE.md rule 8 + scenario 22 for vendor endpoints: no cross-vendor access; cross-tenant → 404.

use App\Modules\Identity\Models\User;
use App\Modules\Shared\Sms\SmsSender;
use App\Modules\Vendor\Models\BusinessMember;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('documents');
    [$this->a, $this->ownerA, $this->tokenA] = makeBusiness('approved');
    [$this->b, $this->ownerB, $this->tokenB] = makeBusiness('approved');
    $hA = bearer($this->tokenA);
    $this->storeA = $this->postJson("/api/v1/vendor/businesses/{$this->a->uuid}/stores", storePayload(), $hA)->json('data.uuid');
    $this->docA = $this->post("/api/v1/vendor/businesses/{$this->a->uuid}/documents", ['type' => 'other', 'file' => fakePdf()], $hA)->json('data.uuid');
    [, $this->memberA] = addMember($this->a, 'staff');
});

it('returns 404 on every business-scoped endpoint for another vendor', function (string $method, string $path, array $body = []) {
    $path = strtr($path, ['{b}' => $this->a->uuid, '{s}' => $this->storeA, '{d}' => $this->docA, '{m}' => $this->memberA->uuid]);

    $this->json($method, "/api/v1/vendor/businesses/$path", $body, bearer($this->tokenB))
        ->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
})->group('scenario-22')->with([
    ['GET', '{b}'], ['PATCH', '{b}', ['address_text' => 'x']], ['POST', '{b}/submit'],
    ['GET', '{b}/documents'], ['POST', '{b}/documents', ['type' => 'other']], ['GET', '{b}/documents/{d}/file'],
    ['GET', '{b}/members'], ['POST', '{b}/members', ['phone' => '0711111111', 'role' => 'staff']],
    ['PATCH', '{b}/members/{m}', ['role' => 'manager']], ['DELETE', '{b}/members/{m}'],
    ['GET', '{b}/stores'], ['POST', '{b}/stores', []], ['GET', '{b}/stores/{s}'], ['PATCH', '{b}/stores/{s}', ['status' => 'paused']],
    ['GET', '{b}/stores/{s}/hours'], ['PUT', '{b}/stores/{s}/hours', []],
    ['GET', '{b}/stores/{s}/delivery-settings'], ['PUT', '{b}/stores/{s}/delivery-settings', []],
    ['GET', '{b}/stores/{s}/staff'], ['PUT', '{b}/stores/{s}/staff/{m}', ['role' => 'cashier']], ['DELETE', '{b}/stores/{s}/staff/{m}'],
]);

it('returns 404 when mixing my business with another vendor\'s store, document or member', function () {
    $hB = bearer($this->tokenB);
    $mine = $this->b->uuid;
    $this->getJson("/api/v1/vendor/businesses/$mine/stores/{$this->storeA}", $hB)->assertNotFound();
    $this->get("/api/v1/vendor/businesses/$mine/documents/{$this->docA}/file", $hB)->assertNotFound();
    $storeB = $this->postJson("/api/v1/vendor/businesses/$mine/stores", storePayload(), $hB)->json('data.uuid');
    $this->putJson("/api/v1/vendor/businesses/$mine/stores/$storeB/staff/{$this->memberA->uuid}", ['role' => 'cashier'], $hB)->assertNotFound();
    $this->patchJson("/api/v1/vendor/businesses/$mine/members/{$this->memberA->uuid}", ['role' => 'manager'], $hB)->assertNotFound();
    expect(DB::table('business_members')->where('id', $this->memberA->id)->value('role'))->toBe('staff');
});

it('makes cross-business store staff impossible at the database level', function () {
    $storeIdA = DB::table('stores')->where('uuid', $this->storeA)->value('id');
    [, $memberB] = addMember($this->b, 'staff');

    // forged business_id matching the member but not the store
    expect(fn () => DB::transaction(fn () => DB::table('store_staff')->insert(['store_id' => $storeIdA, 'business_id' => $this->b->id, 'member_id' => $memberB->id, 'role' => 'cashier'])))
        ->toThrow(QueryException::class, 'foreign key');
    // forged business_id matching the store but not the member
    expect(fn () => DB::transaction(fn () => DB::table('store_staff')->insert(['store_id' => $storeIdA, 'business_id' => $this->a->id, 'member_id' => $memberB->id, 'role' => 'cashier'])))
        ->toThrow(QueryException::class, 'foreign key');
});

it('blocks other apps, guests and pending members from vendor endpoints', function () {
    $this->getJson("/api/v1/vendor/businesses/{$this->a->uuid}")->assertStatus(401);
    $this->getJson("/api/v1/vendor/businesses/{$this->a->uuid}", bearer(tokenFor($this->ownerA, 'customer')))
        ->assertStatus(403)->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');

    $invited = User::factory()->create();
    BusinessMember::query()->create(['business_id' => $this->a->id, 'user_id' => $invited->id, 'role' => 'staff', 'status' => 'invited']);
    $this->getJson("/api/v1/vendor/businesses/{$this->a->uuid}", bearer(tokenFor($invited, 'vendor', 'otp')))->assertNotFound();
})->group('scenario-22');

it('applies role permissions inside a business', function () {
    [, , $staffToken] = addMember($this->a, 'staff');
    [, , $managerToken] = addMember($this->a, 'manager');
    $base = "/api/v1/vendor/businesses/{$this->a->uuid}";
    $staff = bearer($staffToken);
    $manager = bearer($managerToken);

    // staff: read-only on stores, nothing on team/documents
    $this->getJson("$base/stores/{$this->storeA}", $staff)->assertOk();
    $this->patchJson("$base/stores/{$this->storeA}", ['status' => 'paused'], $staff)->assertStatus(403)->assertJsonPath('code', 'VENDOR_ROLE_FORBIDDEN');
    $this->getJson("$base/members", $staff)->assertStatus(403);
    $this->getJson("$base/documents", $staff)->assertStatus(403);
    $this->patchJson($base, ['address_text' => 'x'], $staff)->assertStatus(403);

    // manager: manages stores and staff, but not managers, legal details or documents
    $this->patchJson("$base/stores/{$this->storeA}", ['prep_time_minutes' => 15], $manager)->assertOk();
    $this->postJson("$base/members", ['phone' => '0712121212', 'role' => 'staff'], $manager)->assertCreated();
    $this->postJson("$base/members", ['phone' => '0713131313', 'role' => 'manager'], $manager)->assertStatus(403);
    $this->patchJson($base, ['legal_name' => 'Changed'], $manager)->assertStatus(403);
    $this->post("$base/documents", ['type' => 'other', 'file' => fakePdf()], $manager)->assertStatus(403);
    $ownerMember = BusinessMember::query()->where('business_id', $this->a->id)->where('role', 'owner')->value('uuid');
    $this->deleteJson("$base/members/$ownerMember", [], $manager)->assertStatus(403);
});

it('runs the invitation flow by phone, with consent', function () {
    $base = "/api/v1/vendor/businesses/{$this->a->uuid}";
    $owner = bearer($this->tokenA);

    $this->postJson("$base/members", ['phone' => '0755555555', 'role' => 'manager'], $owner)
        ->assertCreated()->assertJsonPath('data.status', 'invited')->assertJsonPath('data.user.phone', '+93755555555');
    $this->postJson("$base/members", ['phone' => '+93755555555', 'role' => 'staff'], $owner)->assertStatus(409)->assertJsonPath('code', 'MEMBER_ALREADY_EXISTS');
    expect(app(SmsSender::class)->lastTo('+93755555555'))->not->toBeNull();

    // The invitee signs in (SMS code is fine for them — not yet a manager)
    $invitee = User::query()->where('phone', '+93755555555')->sole();
    $h = bearer(tokenFor($invitee, 'vendor', 'otp'));
    $res = $this->getJson('/api/v1/vendor/invitations', $h)->assertOk()->assertJsonCount(1, 'data');
    recordFixture('vendor-invitations', $res);
    $invite = $res->json('data.0.uuid');

    // Someone else can't accept it
    $this->postJson("/api/v1/vendor/invitations/$invite/accept", [], bearer($this->tokenB))->assertNotFound();

    // Managers need a password before accepting
    $this->postJson("/api/v1/vendor/invitations/$invite/accept", [], $h)->assertStatus(422)->assertJsonPath('code', 'PASSWORD_REQUIRED');
    $this->putJson('/api/v1/me/password', ['password' => 'Manager-pass-1', 'password_confirmation' => 'Manager-pass-1'], $h)->assertNoContent();
    $this->postJson("/api/v1/vendor/invitations/$invite/accept", [], $h)->assertOk()->assertJsonPath('data.role', 'manager');

    $this->getJson($base, $h)->assertOk()->assertJsonPath('data.my_role', 'manager');

    // Removing the member cuts access and their store assignments
    $memberUuid = BusinessMember::query()->where('user_id', $invitee->id)->value('uuid');
    $this->putJson("$base/stores/{$this->storeA}/staff/$memberUuid", ['role' => 'manager'], $owner)->assertOk();
    $this->deleteJson("$base/members/$memberUuid", [], $owner)->assertNoContent();
    $this->getJson($base, $h)->assertNotFound();
    expect(DB::table('store_staff')->count())->toBe(0);
});

it('assigns store staff and lists them', function () {
    $base = "/api/v1/vendor/businesses/{$this->a->uuid}/stores/{$this->storeA}/staff";
    $owner = bearer($this->tokenA);
    $this->putJson("$base/{$this->memberA->uuid}", ['role' => 'packer'], $owner)->assertOk();
    $this->putJson("$base/{$this->memberA->uuid}", ['role' => 'cashier'], $owner)->assertOk();
    $this->getJson($base, $owner)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.store_role', 'cashier');
    $this->deleteJson("$base/{$this->memberA->uuid}", [], $owner)->assertNoContent();
    $this->deleteJson("$base/{$this->memberA->uuid}", [], $owner)->assertNotFound();
});
