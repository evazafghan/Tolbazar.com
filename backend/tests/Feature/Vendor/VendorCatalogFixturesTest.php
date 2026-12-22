<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
 * The vendor website's catalogue screens (VENDOR_WEB.md §6, part 2) read these responses. This walks one
 * business through store → hours → delivery settings → product → image → offer → stock → discount with real
 * calls, checks the fields the site relies on and, with RECORD_FIXTURES=1, saves them as client fixtures.
 */
beforeEach(function () {
    Storage::fake('media');
});

it('serves the responses the vendor catalogue screens read', function () {
    [$b, , $token] = makeBusiness('approved');
    $h = bearer($token) + ['Accept-Language' => 'en'];
    $base = "/api/v1/vendor/businesses/{$b->uuid}";

    // Store, opening hours and own-delivery settings.
    $store = $this->postJson("$base/stores", storePayload(['slug' => 'fixture-kabul', 'supports_pickup' => true, 'min_order_amount' => 50000]), $h)
        ->assertCreated()->json('data.uuid');
    recordFixture('vendor-store-hours', $this->putJson("$base/stores/$store/hours", ['hours' => weekHours()], $h)->assertOk()->assertJsonCount(7, 'data'));
    recordFixture('vendor-delivery-settings', $this->putJson("$base/stores/$store/delivery-settings", [
        'is_enabled' => true, 'fee_mode' => 'flat', 'flat_fee_amount' => 10000, 'free_over_amount' => 500000,
        'max_distance_km' => 8, 'delivery_time_min' => 30, 'delivery_time_max' => 90,
    ], $h)->assertOk()->assertJsonPath('data.flat_fee.amount', 10000));
    $this->patchJson("$base/stores/$store", ['status' => 'active'], $h)->assertOk()->assertJsonPath('data.status', 'active');
    recordFixture('vendor-store', $this->getJson("$base/stores/$store?include_translations=1", $h)->assertOk()
        ->assertJsonPath('data.name.ps', 'د کابل څانګه')->assertJsonPath('data.vendor_delivery_enabled', true));
    recordFixture('vendor-stores', $this->getJson("$base/stores", $h)->assertOk()->assertJsonPath('data.0.uuid', $store));

    // A category with attributes (added by an admin), as the product form reads it.
    $cat = DB::table('categories')->where('slug', 'electronics')->first();
    $admin = bearer(adminToken('admin_super'));
    $this->postJson("/api/v1/admin/categories/{$cat->uuid}/attributes", [
        'code' => 'storage', 'name' => ['en' => 'Storage', 'ps' => 'حافظه'], 'type' => 'select', 'is_required' => true,
        'options' => [['value' => '128', 'label' => ['en' => '128 GB']], ['value' => '256', 'label' => ['en' => '256 GB']]],
    ], $admin)->assertCreated();
    recordFixture('category', $this->getJson('/api/v1/categories/electronics', ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonPath('data.attributes.0.code', 'storage'));

    // Product with two variants and a photo.
    $product = $this->postJson("$base/products", [
        'category_uuid' => $cat->uuid, 'name' => ['ps' => 'سمارټ فون', 'en' => 'Smart Phone 12'],
        'description' => ['en' => 'A fast phone.'], 'brand' => 'Acme', 'condition' => 'new', 'attributes' => ['storage' => '128'],
        'variants' => [['sku' => 'SP12-BLK', 'attributes' => ['color' => 'black']], ['sku' => 'SP12-WHT', 'attributes' => ['color' => 'white']]],
    ], $h)->assertCreated()->json('data.uuid');
    $this->post("$base/products/$product/images", ['image' => fakeJpeg(800, 800), 'alt' => ['en' => 'Front']], $h)->assertCreated();
    recordFixture('vendor-product', $this->getJson("$base/products/$product?include_translations=1", $h)->assertOk()
        ->assertJsonPath('data.attributes.storage', '128')->assertJsonCount(2, 'data.variants')->assertJsonCount(1, 'data.images'));
    recordFixture('vendor-products', $this->getJson("$base/products", $h)->assertOk()->assertJsonPath('data.0.uuid', $product)
        ->assertJsonStructure(['meta' => ['next_cursor']]));

    // Offer with stock and a movement (offers can be made before approval; they sell once approved).
    $variant = $this->getJson("$base/products/$product", $h)->json('data.variants.0.uuid');
    $offers = "$base/stores/$store/offers";
    $offer = $this->postJson($offers, ['variant_uuid' => $variant, 'price_amount' => 1250000, 'compare_at_amount' => 1400000, 'initial_stock' => 5, 'low_stock_threshold' => 2], $h)
        ->assertCreated()->json('data.uuid');
    recordFixture('vendor-offer', $this->postJson("$offers/$offer/stock", ['type' => 'damage', 'qty' => 1, 'reason' => 'Cracked screen'], $h)
        ->assertOk()->assertJsonPath('data.inventory.on_hand', 4));
    recordFixture('vendor-offers', $this->getJson($offers, $h)->assertOk()->assertJsonPath('data.0.product_uuid', $product));
    recordFixture('vendor-movements', $this->getJson("$offers/$offer/movements", $h)->assertOk()->assertJsonPath('data.0.reason', 'Cracked screen'));

    // Discount on the product.
    $this->postJson("$base/discounts", [
        'name' => ['en' => 'Eid sale', 'ps' => 'د اختر تخفیف'], 'scope' => 'product', 'scope_uuid' => $product,
        'type' => 'percent', 'value' => 1000, 'starts_at' => now()->subHour()->toIso8601String(), 'ends_at' => now()->addWeek()->toIso8601String(),
    ], $h)->assertCreated();
    recordFixture('vendor-discounts', $this->getJson("$base/discounts?include_translations=1", $h)->assertOk()
        ->assertJsonPath('data.0.scope_uuid', $product)->assertJsonPath('data.0.name.en', 'Eid sale'));
});
