<?php

use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Orders\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function quote(string $token, array $body = []): array
{
    return test()->postJson('/api/v1/checkout/quote', $body, bearer($token))->assertOk()->json('data');
}

it('requires a signed-in customer and a non-empty cart', function () {
    $this->postJson('/api/v1/checkout/quote')->assertUnauthorized();
    [, , $vendorToken] = makeBusiness('approved');
    $this->postJson('/api/v1/checkout/quote', [], bearer($vendorToken))->assertForbidden()->assertJsonPath('code', 'TOKEN_ABILITY_MISSING');
    [, $t] = makeCustomer();
    $this->postJson('/api/v1/checkout/quote', [], bearer($t))->assertStatus(422)->assertJsonPath('code', 'CART_EMPTY');
});

it('prices lines with the vendor discount and snapshots them onto the order', function () {
    [, $t] = makeCustomer();
    $shop = makeShop(price: 10000);
    $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/discounts", [
        'name' => ['en' => 'Eid sale', 'ps' => 'د اختر تخفیف'], 'scope' => 'business', 'type' => 'percent', 'value' => 2000,
        'starts_at' => now()->subHour()->toIso8601String(), 'ends_at' => now()->addDay()->toIso8601String(),
    ], bearer($shop['token']))->assertCreated();
    addToCart($t, $shop['offer'], 3);

    $q = quote($t);
    $item = $q['groups'][0]['items'][0];
    expect($q['groups'][0]['fulfillment']['method'])->toBe('pickup') // no address: pickup is the only option
        ->and($item['unit_price']['amount'])->toBe(10000)
        ->and($item['unit_discount']['amount'])->toBe(2000)
        ->and($item['line_total']['amount'])->toBe(24000)
        ->and($q['totals']['vendor_savings']['amount'])->toBe(6000)
        ->and($q['totals']['total']['amount'])->toBe(24000);

    $o = $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem() + ['Accept-Language' => 'ps-AF'])
        ->assertCreated()->json('data.vendor_orders.0.items.0');
    expect($o['unit_price']['amount'])->toBe(10000)->and($o['discount']['amount'])->toBe(6000)->and($o['line_total']['amount'])->toBe(24000)
        ->and($o['name'])->toBe('ګرځنده تلیفون');
    $snapshot = DB::table('order_items')->value('product_name_snapshot');
    expect(json_decode($snapshot, true))->toBe(['en' => 'Mobile Phone X', 'ps' => 'ګرځنده تلیفون']);
});

it('reports what blocks an order: stock, minimum order, fulfilment, range', function () {
    [$u, $t] = makeCustomer();
    $near = makeAddress($u);
    $far = makeAddress($u, 34.90, 69.60); // ~55 km away

    $stock = makeShop(price: 1000, stock: 2);
    addToCart($t, $stock['offer'], 2);
    $stock['offer']->refresh();
    DB::transaction(fn () => app(StockService::class)->move($stock['offer'], 'adjust', -1, null, 'damaged'));

    $min = makeShop(price: 1000, storeOver: ['min_order_amount' => 50000]);
    addToCart($t, $min['offer'], 1);

    $deliveryOnly = makeShop(price: 1000, storeOver: ['supports_pickup' => false]);
    enableVendorDelivery($deliveryOnly['store'], ['max_distance_km' => 5]);
    addToCart($t, $deliveryOnly['offer'], 1);

    $groups = fn (array $q) => collect($q['groups'])->keyBy('store.uuid');

    $q = quote($t);
    expect($q['placeable'])->toBeFalse();
    $g = $groups($q);
    expect($g[$stock['store']->uuid]['issues'])->toBe(['ITEM_INSUFFICIENT_STOCK'])
        ->and($g[$stock['store']->uuid]['items'][0]['issue'])->toBe('INSUFFICIENT_STOCK')
        ->and($g[$min['store']->uuid]['issues'])->toBe(['BELOW_MIN_ORDER'])
        ->and($g[$deliveryOnly['store']->uuid]['issues'])->toBe(['NO_FULFILLMENT_METHOD']);
    $vd = collect($g[$deliveryOnly['store']->uuid]['fulfillment']['options'])->firstWhere('method', 'vendor_delivery');
    expect($vd['reason'])->toBe('ADDRESS_REQUIRED');

    $g = $groups(quote($t, ['address_id' => $far->uuid]));
    $vd = collect($g[$deliveryOnly['store']->uuid]['fulfillment']['options'])->firstWhere('method', 'vendor_delivery');
    expect($vd['available'])->toBeFalse()->and($vd['reason'])->toBe('OUT_OF_RANGE')->and($vd['distance_km'])->toBeGreaterThan(40);

    $g = $groups(quote($t, ['address_id' => $near->uuid, 'fulfillment' => [['store' => $stock['store']->uuid, 'method' => 'platform_delivery']]]));
    expect($g[$deliveryOnly['store']->uuid]['issues'])->toBe([])
        ->and($g[$deliveryOnly['store']->uuid]['fulfillment']['method'])->toBe('vendor_delivery')
        ->and($g[$stock['store']->uuid]['issues'])->toContain('METHOD_UNAVAILABLE');

    $q = quote($t);
    $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertStatus(409)->assertJsonPath('code', 'QUOTE_NOT_PLACEABLE');
});

it('waives the vendor delivery fee above the store\'s free-delivery threshold', function () {
    [$u, $t] = makeCustomer();
    $a = makeAddress($u);
    $shop = makeShop(price: 20000);
    enableVendorDelivery($shop['store'], ['flat_fee_amount' => 5000, 'free_over_amount' => 50000]);
    addToCart($t, $shop['offer'], 2);
    expect(quote($t, ['address_id' => $a->uuid])['groups'][0]['delivery_fee']['amount'])->toBe(5000);
    addToCart($t, $shop['offer'], 3);
    expect(quote($t, ['address_id' => $a->uuid])['groups'][0]['delivery_fee']['amount'])->toBe(0);
});

it('never uses another customer\'s address or quote', function () {
    [$u1, $t1] = makeCustomer();
    [, $t2] = makeCustomer();
    $a1 = makeAddress($u1);
    $shop = makeShop();
    addToCart($t1, $shop['offer'], 1);
    addToCart($t2, $shop['offer'], 1);
    $this->postJson('/api/v1/checkout/quote', ['address_id' => $a1->uuid], bearer($t2))->assertNotFound()->assertJsonPath('code', 'ADDRESS_NOT_FOUND');
    $q1 = quote($t1);
    $this->postJson('/api/v1/orders', ['quote_id' => $q1['quote_id'], 'payment_method' => 'cod'], bearer($t2) + idem())
        ->assertNotFound()->assertJsonPath('code', 'QUOTE_NOT_FOUND');
});

it('asks for a new quote when it expired, a price changed or stock ran out', function () {
    [, $t] = makeCustomer();
    $shop = makeShop(price: 10000, stock: 3);
    addToCart($t, $shop['offer'], 2);
    $place = fn (array $q) => $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem());

    $q = quote($t);
    $this->travel(config('tolbazar.orders.quote_ttl_minutes') + 1)->minutes();
    $place($q)->assertStatus(409)->assertJsonPath('code', 'QUOTE_EXPIRED');
    $this->travelBack();

    $q = quote($t);
    $this->patchJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/stores/{$shop['store']->uuid}/offers/{$shop['offer']->uuid}",
        ['price_amount' => 11000], bearer($shop['token']))->assertOk();
    $place($q)->assertStatus(409)->assertJsonPath('code', 'PRICE_CHANGED');

    $q = quote($t);
    DB::transaction(fn () => app(StockService::class)->move($shop['offer']->refresh(), 'adjust', -2, null, 'sold in shop'));
    $place($q)->assertStatus(409)->assertJsonPath('code', 'STOCK_CHANGED');
    expect(Order::count())->toBe(0)->and(Inventory::find($shop['offer']->id)->reserved)->toBe(0);
});

it('accepts cash on delivery only and no Stars yet', function () {
    [, $t] = makeCustomer();
    addToCart($t, makeShop()['offer'], 1);
    $q = quote($t);
    $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'online'], bearer($t) + idem())
        ->assertStatus(422)->assertJsonPath('code', 'PAYMENT_METHOD_UNAVAILABLE');
    $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod', 'stars_to_redeem' => 50], bearer($t) + idem())
        ->assertStatus(422)->assertJsonPath('code', 'STARS_NOT_AVAILABLE');
});

it('places an order exactly once per Idempotency-Key', function () {
    [, $t] = makeCustomer();
    $shop = makeShop(stock: 5);
    addToCart($t, $shop['offer'], 2);
    $q = quote($t);
    $body = ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'];

    $this->postJson('/api/v1/orders', $body, bearer($t))->assertStatus(400)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');

    $key = ['Idempotency-Key' => 'order-key-0000000001'];
    $first = $this->postJson('/api/v1/orders', $body, bearer($t) + $key)->assertCreated();
    $replay = $this->postJson('/api/v1/orders', $body, bearer($t) + $key)->assertCreated()->assertHeader('Idempotent-Replayed', 'true');
    expect($replay->json('data.uuid'))->toBe($first->json('data.uuid'))
        ->and(Order::count())->toBe(1)
        ->and(Inventory::find($shop['offer']->id)->reserved)->toBe(2);

    $this->postJson('/api/v1/orders', $body + ['note' => 'different'], bearer($t) + $key)
        ->assertStatus(422)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
    $this->postJson('/api/v1/orders', $body, bearer($t) + idem())->assertStatus(409)->assertJsonPath('code', 'QUOTE_ALREADY_PLACED');

    // Keys are per customer: another customer may use the same key value.
    [, $t2] = makeCustomer();
    addToCart($t2, $shop['offer'], 1);
    $this->postJson('/api/v1/orders', ['quote_id' => quote($t2)['quote_id'], 'payment_method' => 'cod'], bearer($t2) + $key)->assertCreated();
});

it('keeps placed orders consistent at the database level', function () {
    [, $t] = makeCustomer();
    addToCart($t, makeShop(price: 10000)['offer'], 2);
    $this->postJson('/api/v1/orders', ['quote_id' => quote($t)['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated();
    $vo = DB::table('vendor_orders')->first();

    $fails = fn (callable $f) => expect(fn () => DB::transaction($f))->toThrow(QueryException::class);
    $fails(fn () => DB::table('vendor_orders')->where('id', $vo->id)->update(['total_amount' => 1, 'subtotal_amount' => 1]));
    $fails(fn () => DB::table('order_items')->update(['qty' => 5]));
    $fails(fn () => DB::table('order_items')->delete());
    $fails(fn () => DB::table('order_status_history')->delete());
    // Deferred (commit-time) checks; the test itself runs inside a transaction, so make them immediate.
    $immediate = fn (callable $f) => function () use ($f) {
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
        $f();
    };
    // Line totals must add up to the vendor order, vendor orders to the parent order.
    $item = (array) DB::table('order_items')->first();
    unset($item['id']);
    $fails($immediate(fn () => DB::table('order_items')->insert(['vendor_order_id' => $vo->id] + $item)));
    // A refund can never exceed what the vendor order was worth.
    $fails($immediate(fn () => DB::table('refunds')->insert(['uuid' => (string) str()->uuid(), 'refundable_type' => 'vendor_order',
        'refundable_id' => $vo->id, 'amount' => $vo->total_amount + 1, 'method' => 'cash', 'reason' => 'test'])));
    // Status columns may change.
    DB::transaction(fn () => DB::table('vendor_orders')->where('id', $vo->id)->update(['status' => 'accepted', 'accepted_at' => now()]));
    expect(DB::table('vendor_orders')->value('status'))->toBe('accepted');
});
