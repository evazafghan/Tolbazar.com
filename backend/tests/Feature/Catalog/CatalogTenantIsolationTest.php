<?php

use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Inventory\Models\Discount;
use App\Modules\Inventory\Models\Inventory;

/*
 * CLAUDE.md rule 8 for every Phase 5 vendor endpoint: a vendor of business A gets 404 —
 * never 403 or data — for anything of business B, even when using A's own business uuid
 * with B's child resource uuids.
 */

beforeEach(function () {
    [$this->a, , $this->tokenA] = makeBusiness('approved');
    [$this->b] = makeBusiness('approved');
    $this->storeB = makeStore($this->b);
    $this->productB = makeProduct($this->b);
    $this->variantB = $this->productB->variants()->first();
    $this->imageB = tap(new ProductImage([
        'product_id' => $this->productB->id, 'disk' => 'media', 'path' => 'x', 'variants' => [], 'width' => 400, 'height' => 400, 'sha256' => str_repeat('0', 64),
    ]), fn ($i) => $i->save());
    $this->offerB = makeOffer($this->storeB, $this->productB);
    $this->discountB = tap(new Discount(['name' => ['en' => 'B sale'], 'scope' => 'business', 'type' => 'percent', 'value' => 500, 'starts_at' => now()]),
        function ($d) {
            $d->business_id = $this->b->id;
            $d->save();
        });
    $this->storeA = makeStore($this->a);
});

dataset('cross_tenant', [
    // [method, path template] — {B} = business B, {A} = business A (the caller's own)
    'list B products' => ['GET', '/vendor/businesses/{B}/products'],
    'create in B' => ['POST', '/vendor/businesses/{B}/products'],
    'show B product' => ['GET', '/vendor/businesses/{B}/products/{P}'],
    'show B product via A' => ['GET', '/vendor/businesses/{A}/products/{P}'],
    'update B product via A' => ['PATCH', '/vendor/businesses/{A}/products/{P}'],
    'delete B product via A' => ['DELETE', '/vendor/businesses/{A}/products/{P}'],
    'submit B product via A' => ['POST', '/vendor/businesses/{A}/products/{P}/submit'],
    'archive B product via A' => ['POST', '/vendor/businesses/{A}/products/{P}/archive'],
    'restore B product via A' => ['POST', '/vendor/businesses/{A}/products/{P}/restore'],
    'add variant to B product via A' => ['POST', '/vendor/businesses/{A}/products/{P}/variants'],
    'edit B variant via A' => ['PATCH', '/vendor/businesses/{A}/products/{P}/variants/{V}'],
    'delete B variant via A' => ['DELETE', '/vendor/businesses/{A}/products/{P}/variants/{V}'],
    'upload to B product via A' => ['POST', '/vendor/businesses/{A}/products/{P}/images'],
    'edit B image via A' => ['PATCH', '/vendor/businesses/{A}/products/{P}/images/{I}'],
    'delete B image via A' => ['DELETE', '/vendor/businesses/{A}/products/{P}/images/{I}'],
    'list B offers' => ['GET', '/vendor/businesses/{B}/stores/{S}/offers'],
    'list B store offers via A' => ['GET', '/vendor/businesses/{A}/stores/{S}/offers'],
    'create offer in B store via A' => ['POST', '/vendor/businesses/{A}/stores/{S}/offers'],
    'show B offer via A store' => ['GET', '/vendor/businesses/{A}/stores/{SA}/offers/{O}'],
    'update B offer via A store' => ['PATCH', '/vendor/businesses/{A}/stores/{SA}/offers/{O}'],
    'stock B offer via A store' => ['POST', '/vendor/businesses/{A}/stores/{SA}/offers/{O}/stock'],
    'movements B offer via A store' => ['GET', '/vendor/businesses/{A}/stores/{SA}/offers/{O}/movements'],
    'list B discounts' => ['GET', '/vendor/businesses/{B}/discounts'],
    'create B discount' => ['POST', '/vendor/businesses/{B}/discounts'],
    'update B discount via A' => ['PATCH', '/vendor/businesses/{A}/discounts/{D}'],
    'delete B discount via A' => ['DELETE', '/vendor/businesses/{A}/discounts/{D}'],
]);

it('returns 404 for another business\'s catalog, stock and discounts', function (string $method, string $path) {
    $url = '/api/v1'.strtr($path, [
        '{A}' => $this->a->uuid, '{B}' => $this->b->uuid, '{P}' => $this->productB->uuid, '{V}' => $this->variantB->uuid,
        '{I}' => $this->imageB->uuid, '{S}' => $this->storeB->uuid, '{SA}' => $this->storeA->uuid, '{O}' => $this->offerB->uuid,
        '{D}' => $this->discountB->uuid,
    ]);
    $body = ['type' => 'receive', 'qty' => 1, 'price_amount' => 1, 'name' => ['en' => 'Hack'], 'variant_uuid' => $this->variantB->uuid];
    $this->json($method, $url, $body, bearer($this->tokenA) + ['Accept-Language' => 'en'])
        ->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');

    // Nothing of B changed.
    expect($this->productB->refresh()->status)->toBe('approved')
        ->and($this->offerB->refresh()->price_amount)->toBe(50000)
        ->and(Inventory::query()->find($this->offerB->id)->on_hand)->toBe(10)
        ->and(Discount::query()->whereKey($this->discountB->id)->exists())->toBeTrue();
})->group('scenario-22')->with('cross_tenant');
