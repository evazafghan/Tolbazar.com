<?php

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    [$this->b, , $this->vendorToken] = makeBusiness('approved');
    $this->store = makeStore($this->b, over: ['min_order_amount' => 100000]);
    $this->phone = makeOffer($this->store, makeProduct($this->b), price: 30000, stock: 3);
    [$b2] = makeBusiness('approved');
    $this->store2 = makeStore($b2);
    $this->tea = makeOffer($this->store2, makeProduct($b2, categorySlug: 'grocery', name: ['en' => 'Green tea']), price: 15050, stock: 50);
    $this->customer = User::factory()->withRole('customer')->create();
    $this->ctoken = tokenFor($this->customer, 'web_customer');
});

function guestCart(): string
{
    return test()->postJson('/api/v1/cart')->assertCreated()->json('cart_token');
}

it('lets a guest build a multi-vendor cart grouped by store with live prices', function () {
    $token = guestCart();
    $h = ['X-Cart-Token' => $token, 'Accept-Language' => 'en'];
    $this->putJson("/api/v1/cart/items/{$this->phone->uuid}", ['qty' => 2], $h)->assertOk();
    $res = $this->putJson("/api/v1/cart/items/{$this->tea->uuid}", ['qty' => 3], $h)->assertOk();

    $res->assertJsonCount(2, 'data.groups')
        ->assertJsonPath('data.item_count', 5)
        ->assertJsonPath('data.subtotal.amount', 2 * 30000 + 3 * 15050)
        ->assertJsonPath('data.groups.0.store.slug', $this->store->slug)
        ->assertJsonPath('data.groups.0.subtotal.amount', 60000)
        ->assertJsonPath('data.groups.0.meets_min_order', false)
        ->assertJsonPath('data.groups.1.meets_min_order', true)
        ->assertJsonPath('data.groups.1.items.0.listing.product.name', 'Green tea')
        ->assertJsonPath('data.has_issues', false);

    // A price change shows up immediately (nothing is cached in the cart).
    $this->phone->forceFill(['price_amount' => 25000])->save();
    $this->getJson('/api/v1/cart', $h)->assertJsonPath('data.groups.0.items.0.line_total.amount', 50000);

    $this->deleteJson("/api/v1/cart/items/{$this->tea->uuid}", [], $h)->assertOk()->assertJsonCount(1, 'data.groups');
    $this->deleteJson('/api/v1/cart/items', [], $h)->assertOk()->assertJsonPath('data.groups', []);
    expect(DB::table('carts')->value('token_hash'))->toBe(hash('sha256', $token));
});

it('refuses quantities beyond stock or the per-order limit, and offers customers cannot see', function () {
    $h = ['X-Cart-Token' => guestCart()];
    $this->putJson("/api/v1/cart/items/{$this->phone->uuid}", ['qty' => 4], $h)->assertStatus(409)
        ->assertJsonPath('code', 'INSUFFICIENT_STOCK')->assertJsonPath('available', 3);
    $this->tea->forceFill(['max_per_order' => 5])->save();
    $this->putJson("/api/v1/cart/items/{$this->tea->uuid}", ['qty' => 6], $h)->assertStatus(409)->assertJsonPath('code', 'QUANTITY_LIMIT');

    $hidden = makeOffer($this->store, makeProduct($this->b, 'draft'));
    $this->putJson("/api/v1/cart/items/{$hidden->uuid}", ['qty' => 1], $h)->assertStatus(409)->assertJsonPath('code', 'OFFER_UNAVAILABLE');
    $this->putJson('/api/v1/cart/items/not-a-uuid', ['qty' => 1], $h)->assertStatus(409);
    $this->putJson("/api/v1/cart/items/{$this->tea->uuid}", ['qty' => 1.5], $h)->assertUnprocessable();
});

it('flags items that became unavailable or short instead of hiding them', function () {
    $h = ['X-Cart-Token' => guestCart()];
    $this->putJson("/api/v1/cart/items/{$this->phone->uuid}", ['qty' => 3], $h)->assertOk();
    $this->putJson("/api/v1/cart/items/{$this->tea->uuid}", ['qty' => 1], $h)->assertOk();

    DB::transaction(fn () => app(StockService::class)->setOnHand($this->phone, 1, null, 'count'));
    $this->store2->forceFill(['status' => 'paused'])->save();

    $this->getJson('/api/v1/cart', $h)->assertOk()
        ->assertJsonPath('data.has_issues', true)
        ->assertJsonPath('data.groups.0.items.0.issues.0', ['code' => 'INSUFFICIENT_STOCK', 'available' => 1])
        ->assertJsonPath('data.groups.1.items.0.issues.0.code', 'UNAVAILABLE')
        ->assertJsonPath('data.groups.1.items.0.listing', null)
        ->assertJsonPath('data.groups.1.subtotal.amount', 0)
        ->assertJsonPath('data.item_count', 3);
});

it('keeps a customer cart on the account and merges the guest cart after sign-in', function () {
    $guest = guestCart();
    $this->putJson("/api/v1/cart/items/{$this->phone->uuid}", ['qty' => 2], ['X-Cart-Token' => $guest])->assertOk();
    $this->putJson("/api/v1/cart/items/{$this->tea->uuid}", ['qty' => 1], ['X-Cart-Token' => $guest])->assertOk();

    $this->putJson("/api/v1/cart/items/{$this->phone->uuid}", ['qty' => 2], bearer($this->ctoken))->assertOk();
    $this->postJson('/api/v1/cart/merge', ['cart_token' => $guest], bearer($this->ctoken))->assertOk()
        ->assertJsonPath('merged_lines', 2)
        ->assertJsonPath('data.groups.0.items.0.qty', 3) // 2 + 2 capped at stock 3
        ->assertJsonPath('data.groups.1.items.0.qty', 1);
    // The guest cart is gone; its token no longer works.
    $this->getJson('/api/v1/cart', ['X-Cart-Token' => $guest])->assertNotFound()->assertJsonPath('code', 'CART_NOT_FOUND');
    $this->postJson('/api/v1/cart/merge', ['cart_token' => $guest], bearer($this->ctoken))->assertNotFound();
    // Same cart from another customer device.
    $this->getJson('/api/v1/cart', bearer(tokenFor($this->customer, 'customer')))->assertJsonPath('data.item_count', 4);
});

it('isolates carts and rejects non-customer tokens', function () {
    $this->putJson("/api/v1/cart/items/{$this->tea->uuid}", ['qty' => 2], bearer($this->ctoken))->assertOk();
    $other = tokenFor(User::factory()->withRole('customer')->create(), 'customer');
    $this->getJson('/api/v1/cart', bearer($other))->assertOk()->assertJsonPath('data.groups', []);
    $this->getJson('/api/v1/cart', ['X-Cart-Token' => str_repeat('a', 48)])->assertNotFound();
    $this->getJson('/api/v1/cart')->assertNotFound();
    $this->getJson('/api/v1/cart', bearer($this->vendorToken))->assertForbidden()->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');
    $this->getJson('/api/v1/cart', ['Authorization' => 'Bearer 1|invalid'])->assertUnauthorized();
    $this->postJson('/api/v1/cart/merge', ['cart_token' => guestCart()])->assertUnauthorized();

    $this->customer->forceFill(['status' => 'suspended'])->save();
    $this->getJson('/api/v1/cart', bearer($this->ctoken))->assertForbidden();
});

it('saves offers to the wishlist and shows them live', function () {
    $h = bearer($this->ctoken) + ['Accept-Language' => 'en'];
    $this->putJson("/api/v1/me/wishlist/{$this->tea->uuid}", [], $h)->assertNoContent();
    $this->putJson("/api/v1/me/wishlist/{$this->tea->uuid}", [], $h)->assertNoContent(); // idempotent
    $this->putJson("/api/v1/me/wishlist/{$this->phone->uuid}", [], $h)->assertNoContent();
    $this->getJson('/api/v1/me/wishlist', $h)->assertOk()->assertJsonCount(2, 'data');

    $this->store2->forceFill(['status' => 'paused'])->save();
    $list = $this->getJson('/api/v1/me/wishlist', $h)->json('data');
    expect(collect($list)->firstWhere('offer_uuid', $this->tea->uuid))->available->toBeFalse()->listing->toBeNull();

    $this->deleteJson("/api/v1/me/wishlist/{$this->tea->uuid}", [], $h)->assertNoContent();
    $this->getJson('/api/v1/me/wishlist', $h)->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/me/wishlist')->assertUnauthorized();
    $this->getJson('/api/v1/me/wishlist', bearer($this->vendorToken))->assertForbidden();
});
