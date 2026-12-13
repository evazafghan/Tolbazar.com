<?php

use App\Modules\Catalog\Models\Product;
use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Shared\Media\ImageProcessor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('media');
    $this->h = fn (string $t) => bearer($t) + ['Accept-Language' => 'en'];
    $this->electronics = DB::table('categories')->where('slug', 'electronics')->value('uuid');
});

it('scenario 4: a vendor adds a product, it is approved, stocked and found by customers', function () {
    [$b, , $token] = makeBusiness('approved');
    $store = makeStore($b);
    $base = "/api/v1/vendor/businesses/{$b->uuid}";

    // 1. Create the product with two variants.
    $res = $this->postJson("$base/products", [
        'category_uuid' => $this->electronics,
        'name' => ['ps' => 'سمارټ فون', 'fa' => 'گوشی هوشمند', 'en' => 'Smart Phone 12'],
        'description' => ['en' => 'A fast phone with a big battery.'],
        'brand' => 'Acme', 'condition' => 'new',
        'variants' => [
            ['sku' => 'SP12-BLK', 'attributes' => ['color' => 'black']],
            ['sku' => 'SP12-WHT', 'attributes' => ['color' => 'white']],
        ],
    ], ($this->h)($token))->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.slug', 'smart-phone-12')
        ->assertJsonPath('data.has_variants', true)
        ->assertJsonCount(2, 'data.variants')
        ->assertJsonPath('data.variants.0.is_default', true);
    $product = $res->json('data.uuid');
    $black = $res->json('data.variants.0.uuid');
    expect($res->json('data'))->not->toHaveKey('id');

    // 2. Submitting without a photo is refused with the missing items.
    $this->postJson("$base/products/$product/submit", [], ($this->h)($token))
        ->assertStatus(409)->assertJsonPath('code', 'PRODUCT_NOT_READY')->assertJsonPath('missing', ['image']);

    // 3. Upload a photo: re-encoded to WebP renditions.
    $img = $this->post("$base/products/$product/images", ['image' => fakeJpeg(1200, 900), 'alt' => ['en' => 'Front']], ($this->h)($token))
        ->assertCreated()->assertJsonPath('data.width', 1200)->json('data');
    expect(array_keys($img['urls']))->toEqualCanonicalizing(['sm', 'md', 'lg']);
    // Three WebP sizes always; three AVIF sizes too when this PHP build's GD supports AVIF.
    $files = Storage::disk('media')->allFiles("products/$product");
    $byFormat = ['webp' => [], 'avif' => []];
    foreach ($files as $f) {
        $byFormat[pathinfo($f, PATHINFO_EXTENSION)][] = $f;
    }
    expect($files)->toHaveCount(ImageProcessor::avifSupported() ? 6 : 3)
        ->and($byFormat['webp'])->toHaveCount(3)
        ->and($byFormat['avif'])->toHaveCount(ImageProcessor::avifSupported() ? 3 : 0);
    foreach ($byFormat['webp'] as $f) {
        expect(substr(Storage::disk('media')->get($f), 8, 4))->toBe('WEBP');
    }
    foreach ($byFormat['avif'] as $f) {
        expect(substr(Storage::disk('media')->get($f), 4, 8))->toBe('ftypavif');
    }
    expect(getimagesizefromstring(Storage::disk('media')->get(collect($files)->first(fn ($f) => str_contains($f, '/sm.'))))[0])->toBe(320);

    // 4. Submit → admin approves.
    $this->postJson("$base/products/$product/submit", [], ($this->h)($token))->assertOk()->assertJsonPath('data.status', 'pending_review');
    $admin = adminToken('admin_moderator');
    recordFixture('admin-products', $this->getJson('/api/v1/admin/products', ($this->h)($admin))->assertOk()->assertJsonPath('data.0.uuid', $product));
    $this->postJson("/api/v1/admin/products/$product/approve", [], ($this->h)($admin))->assertOk()->assertJsonPath('data.status', 'approved');

    // 5. Offer the black variant at the store with stock.
    $offer = $this->postJson("$base/stores/{$store->uuid}/offers", [
        'variant_uuid' => $black, 'price_amount' => 2_500_000, 'compare_at_amount' => 2_800_000, 'initial_stock' => 7,
    ], ($this->h)($token))->assertCreated()
        ->assertJsonPath('data.price.amount', 2_500_000)
        ->assertJsonPath('data.inventory.on_hand', 7)
        ->assertJsonPath('data.inventory.available', 7)
        ->json('data.uuid');

    // 6. Search projection catches up from the outbox; customers find it.
    dispatchOutbox();
    $this->getJson('/api/v1/products?q=smart', ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.offer_uuid', $offer)
        ->assertJsonPath('data.0.product.name', 'Smart Phone 12')
        ->assertJsonPath('data.0.price.current.amount', 2_500_000)
        ->assertJsonPath('data.0.price.compare_at.amount', 2_800_000)
        ->assertJsonPath('data.0.in_stock', true);
    $this->getJson('/api/v1/products?q=گوشی', ['Accept-Language' => 'fa'])->assertJsonPath('data.0.product.name', 'گوشی هوشمند');
    $this->getJson('/api/v1/products?category=electronics')->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/products?category=fashion')->assertJsonPath('meta.total', 0);

    $page = $this->getJson("/api/v1/products/$product", ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonPath('data.name', 'Smart Phone 12')
        ->assertJsonPath('data.breadcrumb.0.slug', 'electronics')
        ->assertJsonCount(1, 'data.offers')
        ->assertJsonPath('data.offers.0.store.slug', $store->slug);
    expect($page->json('data.offers.0'))->not->toHaveKey('on_hand');
})->group('scenario-4');

it('sends an approved product back to review when its content changes, and hides it meanwhile', function () {
    [$b, , $token] = makeBusiness('approved');
    $p = makeProduct($b);
    makeOffer(makeStore($b), $p);
    dispatchOutbox();
    expect(app(SearchEngine::class)->documents)->toHaveCount(1);

    // Price/stock-independent variant edit: stays approved.
    $v = $p->variants()->first();
    $this->patchJson("/api/v1/vendor/businesses/{$b->uuid}/products/{$p->uuid}/variants/{$v->uuid}", ['barcode' => '123456'], ($this->h)($token))->assertOk();
    expect($p->refresh()->status)->toBe('approved');

    // Name change: back to review, removed from search.
    $this->patchJson("/api/v1/vendor/businesses/{$b->uuid}/products/{$p->uuid}", ['name' => ['en' => 'Renamed phone']], ($this->h)($token))
        ->assertOk()->assertJsonPath('data.status', 'pending_review');
    expect($p->approvals()->pluck('action')->all())->toBe(['submitted']);
    dispatchOutbox();
    expect(app(SearchEngine::class)->documents)->toBe([]);
    $this->getJson("/api/v1/products/{$p->uuid}")->assertNotFound();

    // While under review the vendor cannot edit it.
    $this->patchJson("/api/v1/vendor/businesses/{$b->uuid}/products/{$p->uuid}", ['brand' => 'X'], ($this->h)($token))
        ->assertStatus(409)->assertJsonPath('code', 'PRODUCT_UNDER_REVIEW');

    // Rejection needs a reason and is recorded.
    $admin = adminToken();
    $this->postJson("/api/v1/admin/products/{$p->uuid}/reject", [], ($this->h)($admin))->assertUnprocessable();
    $this->postJson("/api/v1/admin/products/{$p->uuid}/reject", ['reason' => 'Blurry photos'], ($this->h)($admin))
        ->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.status_reason', 'Blurry photos');
    $this->getJson("/api/v1/admin/products/{$p->uuid}", ($this->h)($admin))->assertJsonPath('data.history.1.action', 'rejected');
});

it('only lets an approved business submit, and validates category attributes', function () {
    [$b, , $token] = makeBusiness('pending_review');
    $cat = DB::table('categories')->where('slug', 'mobile-phones')->first();
    $admin = adminToken('admin_ops');
    $this->postJson("/api/v1/admin/categories/{$cat->uuid}/attributes", [
        'code' => 'storage_gb', 'name' => ['en' => 'Storage'], 'type' => 'select', 'is_required' => true, 'is_filterable' => true,
        'options' => [['value' => '64', 'label' => ['en' => '64 GB']], ['value' => '128', 'label' => ['en' => '128 GB']]],
    ], ($this->h)($admin))->assertCreated();

    $base = "/api/v1/vendor/businesses/{$b->uuid}/products";
    $this->postJson($base, ['category_uuid' => $cat->uuid, 'name' => ['en' => 'Phone'], 'attributes' => ['storage_gb' => '256']], ($this->h)($token))
        ->assertUnprocessable()->assertJsonPath('errors', ['attributes.storage_gb' => ['ATTRIBUTE_INVALID']]);
    $this->postJson($base, ['category_uuid' => $cat->uuid, 'name' => ['en' => 'Phone'], 'attributes' => ['ram' => '8']], ($this->h)($token))
        ->assertUnprocessable()->assertJsonPath('errors', ['attributes.ram' => ['ATTRIBUTE_UNKNOWN']]);
    $p = $this->postJson($base, ['category_uuid' => $cat->uuid, 'name' => ['en' => 'Phone']], ($this->h)($token))->assertCreated()->json('data.uuid');
    $this->post("$base/$p/images", ['image' => fakeJpeg()], ($this->h)($token))->assertCreated();

    $this->postJson("$base/$p/submit", [], ($this->h)($token))->assertStatus(409)
        ->assertJsonPath('missing', ['business_approved', 'required_attributes'])->assertJsonPath('attributes', ['storage_gb']);
});

it('rejects bad images without storing anything', function () {
    [$b, , $token] = makeBusiness('approved');
    $p = makeProduct($b, 'draft');
    $url = "/api/v1/vendor/businesses/{$b->uuid}/products/{$p->uuid}/images";

    $this->post($url, ['image' => fakePdf('photo.jpg')], ($this->h)($token))->assertUnprocessable()->assertJsonPath('code', 'IMAGE_TYPE_NOT_ALLOWED');
    $this->post($url, ['image' => fakeJpeg(200, 150)], ($this->h)($token))->assertUnprocessable()->assertJsonPath('code', 'IMAGE_DIMENSIONS_INVALID');
    expect(Storage::disk('media')->allFiles())->toBe([]);
});

it('enforces vendor roles on catalog writes', function () {
    [$b] = makeBusiness('approved');
    [, , $staff] = addMember($b, 'staff');
    [, , $manager] = addMember($b, 'manager');
    $payload = ['category_uuid' => $this->electronics, 'name' => ['en' => 'Lamp']];

    $this->getJson("/api/v1/vendor/businesses/{$b->uuid}/products", ($this->h)($staff))->assertOk();
    $this->postJson("/api/v1/vendor/businesses/{$b->uuid}/products", $payload, ($this->h)($staff))
        ->assertForbidden()->assertJsonPath('code', 'VENDOR_ROLE_FORBIDDEN');
    $this->postJson("/api/v1/vendor/businesses/{$b->uuid}/products", $payload, ($this->h)($manager))->assertCreated();
});

it('archives, restores and deletes products following the workflow', function () {
    [$b, , $token] = makeBusiness('approved');
    $p = makeProduct($b);
    $base = "/api/v1/vendor/businesses/{$b->uuid}/products/{$p->uuid}";

    $this->deleteJson($base, [], ($this->h)($token))->assertStatus(409);
    $this->postJson("$base/archive", [], ($this->h)($token))->assertOk()->assertJsonPath('data.status', 'archived');
    $this->postJson("$base/restore", [], ($this->h)($token))->assertOk()->assertJsonPath('data.status', 'draft');
    $this->deleteJson($base, [], ($this->h)($token))->assertNoContent();
    expect(Product::withTrashed()->find($p->id)->trashed())->toBeTrue();
    $this->getJson($base, ($this->h)($token))->assertNotFound();
});

it('keeps product approvals append-only', function () {
    [$b] = makeBusiness('approved');
    $p = makeProduct($b, 'draft');
    DB::table('product_approvals')->insert(['product_id' => $p->id, 'action' => 'submitted']);

    expect(fn () => DB::transaction(fn () => DB::table('product_approvals')->update(['reason' => 'x'])))
        ->toThrow(QueryException::class);
});
