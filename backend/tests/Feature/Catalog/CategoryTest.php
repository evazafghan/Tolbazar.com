<?php

use Illuminate\Support\Facades\DB;

it('serves the 13 seeded root categories in ps by default', function () {
    $res = $this->getJson('/api/v1/categories', ['Accept-Language' => 'ps-AF'])->assertOk();
    expect($res->json('data'))->toHaveCount(13)
        ->and(array_column($res->json('data'), 'slug'))->toBe([
            'grocery', 'electronics', 'fashion', 'home-furniture', 'health-beauty', 'restaurants-food', 'mobile-phones',
            'vehicles', 'real-estate', 'handicrafts', 'sports-outdoor', 'books-education', 'other',
        ])
        ->and($res->json('data.1.name'))->toBe('برېښنايي توکي');
    $this->getJson('/api/v1/categories', ['Accept-Language' => 'ps-AF', 'If-None-Match' => $res->headers->get('ETag')])->assertStatus(304);
});

it('lets a category admin build a tree with inherited attributes, within depth and cycle rules', function () {
    $h = bearer(adminToken('admin_ops')) + ['Accept-Language' => 'en'];
    $root = DB::table('categories')->where('slug', 'electronics')->value('uuid');

    $phones = $this->postJson('/api/v1/admin/categories', ['parent_uuid' => $root, 'slug' => 'phones', 'name' => ['en' => 'Phones', 'ps' => 'تلیفونونه']], $h)
        ->assertCreated()->assertJsonPath('data.parent_uuid', $root)->json('data.uuid');
    $android = $this->postJson('/api/v1/admin/categories', ['parent_uuid' => $phones, 'slug' => 'android', 'name' => ['en' => 'Android']], $h)
        ->assertCreated()->json('data.uuid');
    $this->postJson('/api/v1/admin/categories', ['parent_uuid' => $android, 'slug' => 'too-deep', 'name' => ['en' => 'Deep']], $h)
        ->assertUnprocessable()->assertJsonPath('code', 'CATEGORY_TOO_DEEP');
    $this->patchJson("/api/v1/admin/categories/$root", ['parent_uuid' => $android], $h)
        ->assertUnprocessable()->assertJsonPath('code', 'CATEGORY_CYCLE');

    $this->postJson("/api/v1/admin/categories/$root/attributes", ['code' => 'warranty_months', 'name' => ['en' => 'Warranty'], 'type' => 'number', 'unit' => 'mo'], $h)->assertCreated();
    $this->postJson("/api/v1/admin/categories/$phones/attributes", ['code' => 'colour', 'name' => ['en' => 'Colour'], 'type' => 'select'], $h)
        ->assertUnprocessable();

    $this->getJson('/api/v1/categories/android', ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonPath('data.path.1.slug', 'phones')
        ->assertJsonPath('data.attributes.0.code', 'warranty_months');

    // Deactivating hides the subtree from the public and from new products.
    $this->patchJson("/api/v1/admin/categories/$phones", ['is_active' => false], $h)->assertOk()->assertJsonPath('data.is_active', false);
    $this->getJson('/api/v1/categories/android')->assertNotFound();
    expect(DB::table('audit_logs')->where('action', 'admin.category_updated')->count())->toBe(1);
});

it('requires the categories.manage permission', function () {
    $this->getJson('/api/v1/admin/categories', bearer(adminToken('admin_support')))->assertForbidden();
    recordFixture('admin-categories', $this->getJson('/api/v1/admin/categories', bearer(adminToken('admin_ops')))->assertOk()->assertJsonCount(13, 'data'));
    [, $owner, $vendor] = makeBusiness('approved');
    $this->getJson('/api/v1/admin/categories', bearer($vendor))->assertForbidden();
});
