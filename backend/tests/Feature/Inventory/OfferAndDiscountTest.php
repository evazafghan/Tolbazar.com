<?php

use App\Modules\Inventory\Contracts\OfferPricing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    [$this->b, , $this->token] = makeBusiness('approved');
    $this->h = bearer($this->token) + ['Accept-Language' => 'en'];
    $this->store = makeStore($this->b);
    $this->product = makeProduct($this->b);
    $this->base = "/api/v1/vendor/businesses/{$this->b->uuid}";
});

it('creates an offer with stock and manages it through the stock endpoint', function () {
    $variant = $this->product->variants()->first()->uuid;
    $url = "{$this->base}/stores/{$this->store->uuid}/offers";
    $offer = $this->postJson($url, ['variant_uuid' => $variant, 'price_amount' => 12000, 'initial_stock' => 4, 'low_stock_threshold' => 2], $this->h)
        ->assertCreated()->assertJsonPath('data.inventory.version', 1)->json('data.uuid');
    $this->postJson($url, ['variant_uuid' => $variant, 'price_amount' => 12000], $this->h)->assertStatus(409)->assertJsonPath('code', 'OFFER_EXISTS');

    $this->postJson("$url/$offer/stock", ['type' => 'receive', 'qty' => 6], $this->h)->assertOk()->assertJsonPath('data.inventory.on_hand', 10);
    $this->postJson("$url/$offer/stock", ['type' => 'damage', 'qty' => 2, 'reason' => 'broken'], $this->h)->assertOk()->assertJsonPath('data.inventory.on_hand', 8);
    $this->postJson("$url/$offer/stock", ['set_on_hand' => 1, 'expected_version' => 1], $this->h)
        ->assertStatus(409)->assertJsonPath('code', 'STOCK_VERSION_CONFLICT')->assertJsonPath('version', 3);
    $this->postJson("$url/$offer/stock", ['set_on_hand' => 1, 'expected_version' => 3], $this->h)
        ->assertOk()->assertJsonPath('data.inventory.on_hand', 1)->assertJsonPath('data.inventory.is_low', true);
    $this->postJson("$url/$offer/stock", ['type' => 'adjust', 'qty' => -5], $this->h)->assertStatus(409)->assertJsonPath('code', 'STOCK_NEGATIVE');

    $moves = $this->getJson("$url/$offer/movements", $this->h)->assertOk()->json('data');
    expect(array_column($moves, 'type'))->toBe(['adjust', 'damage', 'receive', 'receive'])
        ->and(array_column($moves, 'qty'))->toBe([-7, -2, 6, 4])
        ->and($moves[0]['on_hand_after'])->toBe(1);
    $this->getJson("$url?low_stock=1", $this->h)->assertJsonCount(1, 'data');
});

it('validates offer prices as integer minor units', function () {
    $variant = $this->product->variants()->first()->uuid;
    $url = "{$this->base}/stores/{$this->store->uuid}/offers";
    $this->postJson($url, ['variant_uuid' => $variant, 'price_amount' => 99.5], $this->h)->assertUnprocessable();
    $this->postJson($url, ['variant_uuid' => $variant, 'price_amount' => 0], $this->h)->assertUnprocessable();
    $this->postJson($url, ['variant_uuid' => $variant, 'price_amount' => 500, 'compare_at_amount' => 400], $this->h)
        ->assertUnprocessable()->assertJsonPath('code', 'COMPARE_AT_NOT_HIGHER');
});

it('cannot offer another business\'s variant or sell from a closed store', function () {
    [$other] = makeBusiness('approved');
    $foreign = makeProduct($other)->variants()->first()->uuid;
    $this->postJson("{$this->base}/stores/{$this->store->uuid}/offers", ['variant_uuid' => $foreign, 'price_amount' => 100], $this->h)
        ->assertUnprocessable()->assertJsonPath('code', 'VARIANT_NOT_FOUND');

    // The database refuses it too (composite foreign keys).
    $p = makeProduct($other);
    expect(fn () => DB::transaction(fn () => DB::table('store_products')->insert([
        'uuid' => (string) Str::uuid7(), 'business_id' => $this->b->id, 'store_id' => $this->store->id,
        'product_id' => $p->id, 'variant_id' => $p->variants()->value('id'), 'price_amount' => 100,
    ])))->toThrow(QueryException::class);

    $closed = makeStore($this->b, 'closed');
    $this->postJson("{$this->base}/stores/{$closed->uuid}/offers", ['variant_uuid' => $this->product->variants()->first()->uuid, 'price_amount' => 100], $this->h)
        ->assertStatus(409)->assertJsonPath('code', 'STORE_CLOSED');
});

it('applies the single best vendor discount, rounding percent reductions down', function () {
    $offer = makeOffer($this->store, $this->product, price: 99_999);
    $q = fn () => app(OfferPricing::class)->quote([$offer->id])[$offer->id];
    expect($q()->amount)->toBe(99_999)->and($q()->discountUuid)->toBeNull();

    // 15% off the whole business: 99_999 * 0.15 = 14_999.85 → 14_999 off.
    $d1 = $this->postJson("{$this->base}/discounts", [
        'name' => ['en' => 'Eid sale'], 'scope' => 'business', 'type' => 'percent', 'value' => 1500, 'starts_at' => now()->subHour()->toIso8601String(),
    ], $this->h)->assertCreated()->json('data.uuid');
    expect($q()->amount)->toBe(85_000)->and($q()->discountUuid)->toBe($d1)->and($q()->compareAtAmount)->toBe(99_999);

    // A fixed 20_000 off this category beats it; they never stack.
    $cat = DB::table('categories')->where('slug', 'electronics')->value('uuid');
    $d2 = $this->postJson("{$this->base}/discounts", [
        'name' => ['en' => 'Gadgets'], 'scope' => 'category', 'scope_uuid' => $cat, 'type' => 'fixed', 'value' => 20_000,
        'starts_at' => now()->subHour()->toIso8601String(), 'ends_at' => now()->addDay()->toIso8601String(),
    ], $this->h)->assertCreated()->assertJsonPath('data.scope_uuid', $cat)->json('data.uuid');
    expect($q()->amount)->toBe(79_999)->and($q()->discountUuid)->toBe($d2);

    // Not yet started / deactivated discounts are ignored.
    $this->patchJson("{$this->base}/discounts/$d2", ['starts_at' => now()->addHour()->toIso8601String()], $this->h)->assertOk();
    expect($q()->discountUuid)->toBe($d1);
    $this->patchJson("{$this->base}/discounts/$d1", ['is_active' => false], $this->h)->assertOk();
    expect($q()->amount)->toBe(99_999);

    // A fixed discount never pushes the price below zero.
    $this->postJson("{$this->base}/discounts", [
        'name' => ['en' => 'Free'], 'scope' => 'product', 'scope_uuid' => $this->product->uuid, 'type' => 'fixed', 'value' => 500_000, 'starts_at' => now()->subMinute()->toIso8601String(),
    ], $this->h)->assertCreated();
    expect($q()->amount)->toBe(0);
});

it('validates discount values, windows and scopes', function () {
    [$other] = makeBusiness('approved');
    $foreign = makeProduct($other);
    $base = ['name' => ['en' => 'Promo'], 'type' => 'percent', 'value' => 1000, 'starts_at' => now()->toIso8601String()];
    $this->postJson("{$this->base}/discounts", $base + ['scope' => 'product', 'scope_uuid' => $foreign->uuid], $this->h)
        ->assertUnprocessable()->assertJsonPath('code', 'DISCOUNT_SCOPE_NOT_FOUND');
    $this->postJson("{$this->base}/discounts", ['value' => 10001, 'scope' => 'business'] + $base, $this->h)
        ->assertUnprocessable()->assertJsonPath('code', 'DISCOUNT_VALUE_INVALID');
    $this->postJson("{$this->base}/discounts", $base + ['scope' => 'business', 'ends_at' => now()->subDay()->toIso8601String()], $this->h)
        ->assertUnprocessable()->assertJsonPath('code', 'DISCOUNT_WINDOW_INVALID');
    $this->postJson("{$this->base}/discounts", $base + ['scope' => 'store'], $this->h)->assertUnprocessable();
});

it('lets staff view stock but not change it', function () {
    [, , $staff] = addMember($this->b, 'staff');
    $offer = makeOffer($this->store, $this->product);
    $url = "{$this->base}/stores/{$this->store->uuid}/offers/{$offer->uuid}";
    $this->getJson($url, bearer($staff))->assertOk();
    $this->postJson("$url/stock", ['type' => 'receive', 'qty' => 1], bearer($staff))->assertForbidden()->assertJsonPath('code', 'VENDOR_ROLE_FORBIDDEN');
    $this->patchJson($url, ['price_amount' => 1], bearer($staff))->assertForbidden();
});
