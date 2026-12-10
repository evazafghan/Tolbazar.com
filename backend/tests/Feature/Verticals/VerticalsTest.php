<?php

use App\Modules\Search\Engines\DatabaseEngine;
use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * Phase 12 verticals (RATING_SYSTEM.md Part B): real estate, vehicles and handicrafts details
 * on products and auctions, enquiry-only store listings, and search filters.
 */

function vehicleDetails(array $over = []): array
{
    return array_merge(['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2015, 'mileage_km' => 120000, 'fuel' => 'petrol',
        'transmission' => 'automatic', 'plate_province' => 'AF-KAB', 'customs_cleared' => true, 'vin' => 'JTDBR32E720123456'], $over);
}

function propertyDetails(array $over = []): array
{
    return array_merge(['purpose' => 'rent', 'property_type' => 'apartment', 'area_m2' => 120, 'rooms' => 3, 'floor' => 2,
        'has_deed' => true, 'deed_type' => 'sharia', 'features' => ['water', 'electricity', 'solar']], $over);
}

function categoryUuid(string $slug): string
{
    return DB::table('categories')->where('slug', $slug)->value('uuid');
}

/** An approved product in $slug with details, offered at a new store of $shop's business. */
function verticalOffer(array $shop, string $slug, ?array $details, array $name = ['ps' => 'موټر', 'en' => 'Car']): array
{
    $p = makeProduct($shop['business'], 'approved', $slug, $name);
    $vertical = DB::table('categories')->where('slug', $slug)->value('vertical');
    if ($details !== null) {
        $v = app(VerticalDetails::class);
        $v->put('product', $p->id, $vertical, $v->validate($vertical, $details, 'product'));
    }
    $offer = makeOffer($shop['store'], $p);
    dispatchOutbox();

    return [$p, $offer];
}

it('a business lists a vehicle with details; they are checked, kept private where needed and reviewed', function () {
    [$b, , $token] = makeBusiness('approved');
    $base = "/api/v1/vendor/businesses/{$b->uuid}/products";
    $body = ['category_uuid' => categoryUuid('vehicles'), 'name' => ['ps' => 'ټویوټا کرولا', 'en' => 'Toyota Corolla'], 'condition' => 'used'];

    // Wrong values are reported per field under details.*.
    $this->postJson($base, $body + ['details' => vehicleDetails(['year' => 1890, 'fuel' => 'steam', 'vin' => 'IOQ'])], bearer($token))
        ->assertStatus(422)->assertJsonValidationErrors(['details.year', 'details.fuel', 'details.vin']);

    // A draft may start without details, but it cannot be sent for review without them.
    $p = $this->postJson($base, $body, bearer($token))->assertCreated()->assertJsonPath('data.details', null)
        ->assertJsonPath('data.category.vertical', 'vehicles')->json('data.uuid');
    $this->post("$base/$p/images", ['image' => fakeJpeg()], bearer($token) + ['Accept' => 'application/json'])->assertCreated();
    $this->postJson("$base/$p/submit", [], bearer($token))->assertStatus(409)->assertJsonPath('code', 'PRODUCT_NOT_READY')
        ->assertJsonPath('missing', ['vertical_details']);

    $this->patchJson("$base/$p", ['details' => vehicleDetails(['make' => '  Toyota ', 'vin' => 'jtdbr32e720123456'])], bearer($token))->assertOk()
        ->assertJsonPath('data.details.vertical', 'vehicles')->assertJsonPath('data.details.make', 'Toyota')
        ->assertJsonPath('data.details.year', 2015)->assertJsonPath('data.details.vin', 'JTDBR32E720123456');
    $this->postJson("$base/$p/submit", [], bearer($token))->assertOk()->assertJsonPath('data.status', 'pending_review');
    $this->postJson("/api/v1/admin/products/$p/approve", [], bearer(adminToken('admin_moderator')))->assertOk();

    // The same details again change nothing; new details are reviewed content.
    $this->patchJson("$base/$p", ['details' => vehicleDetails()], bearer($token))->assertOk()->assertJsonPath('data.status', 'approved');
    $this->patchJson("$base/$p", ['details' => vehicleDetails(['mileage_km' => 90000])], bearer($token))->assertOk()
        ->assertJsonPath('data.status', 'pending_review');

    // Moving the product out of the vertical drops its details.
    $this->postJson("/api/v1/admin/products/$p/approve", [], bearer(adminToken('admin_moderator')))->assertOk();
    $this->patchJson("$base/$p", ['category_uuid' => categoryUuid('electronics')], bearer($token))->assertOk()->assertJsonPath('data.details', null);
    expect(DB::table('vehicle_details')->count())->toBe(0);

    // Another business never reaches it.
    [$other, , $otherToken] = makeBusiness('approved');
    $this->patchJson("/api/v1/vendor/businesses/{$other->uuid}/products/$p", ['details' => vehicleDetails()], bearer($otherToken))->assertNotFound();
    $this->patchJson("/api/v1/vendor/businesses/{$b->uuid}/products/$p", ['details' => vehicleDetails()], bearer($otherToken))->assertNotFound();
});

it('real estate and vehicles are enquiry-only: shown with details, never in a cart, the store phone for signed-in customers', function () {
    $shop = makeShop();
    [$car, $carOffer] = verticalOffer($shop, 'vehicles', vehicleDetails());
    [$rug, $rugOffer] = verticalOffer($shop, 'handicrafts', ['origin_province' => 'AF-HER', 'artisan_name' => 'Gul Ahmad',
        'materials' => ['wool', 'natural dyes'], 'technique' => 'hand-knotted', 'handmade' => true], ['ps' => 'غالۍ', 'en' => 'Carpet']);

    $res = $this->getJson("/api/v1/products/{$car->uuid}");
    recordFixture('product-vehicle', $res);
    $car_ = $res->assertOk()
        ->assertJsonPath('data.enquiry_only', true)->assertJsonPath('data.category.vertical', 'vehicles')
        ->assertJsonPath('data.details.make', 'Toyota')->assertJsonPath('data.details.customs_cleared', true)->json('data');
    expect($car_['details'])->not->toHaveKey('vin');
    $this->getJson("/api/v1/products/{$rug->uuid}")->assertOk()->assertJsonPath('data.enquiry_only', false)
        ->assertJsonPath('data.details.materials', ['wool', 'natural dyes'])->assertJsonPath('data.details.handmade', true);

    [, $t] = makeCustomer();
    $this->putJson("/api/v1/cart/items/{$carOffer->uuid}", ['qty' => 1], bearer($t))->assertStatus(409)->assertJsonPath('code', 'OFFER_ENQUIRY_ONLY');
    $this->putJson("/api/v1/cart/items/{$rugOffer->uuid}", ['qty' => 1], bearer($t))->assertSuccessful();

    // Contact: signed in only; never for products sold through the cart.
    $this->getJson("/api/v1/products/{$car->uuid}/contact")->assertUnauthorized();
    recordFixture('product-contact', $this->getJson("/api/v1/products/{$car->uuid}/contact", bearer($t)));
    $this->getJson("/api/v1/products/{$car->uuid}/contact", bearer($t))->assertOk()
        ->assertJsonPath('data.stores.0.uuid', $shop['store']->uuid)->assertJsonPath('data.stores.0.phone', '+93700000001');
    $this->getJson("/api/v1/products/{$rug->uuid}/contact", bearer($t))->assertNotFound();
    $this->getJson('/api/v1/products/not-a-uuid/contact', bearer($t))->assertNotFound();

    // A line that became enquiry-only after it was added is not orderable.
    $phone = $shop['offer'];
    addToCart($t, $phone, 1);
    DB::table('products')->where('id', $phone->product_id)->update(['category_id' => DB::table('categories')->where('slug', 'vehicles')->value('id')]);
    $this->postJson('/api/v1/checkout/quote', [], bearer($t))->assertOk()->assertJsonPath('data.placeable', false);
});

it('filters products by vertical details with every search engine', function () {
    $shop = makeShop();
    [$toyota] = verticalOffer($shop, 'vehicles', vehicleDetails());
    [$honda] = verticalOffer($shop, 'vehicles', vehicleDetails(['make' => 'Honda', 'model' => 'Civic', 'year' => 2008, 'fuel' => 'diesel',
        'transmission' => 'manual', 'vin' => null]));
    [$flat] = verticalOffer($shop, 'real-estate', propertyDetails(), ['ps' => 'اپارتمان', 'en' => 'Flat']);
    [$house] = verticalOffer($shop, 'real-estate', propertyDetails(['purpose' => 'sale', 'property_type' => 'house', 'area_m2' => 400, 'rooms' => 6]),
        ['ps' => 'کور', 'en' => 'House']);

    $products = fn (string $qs) => collect($this->getJson("/api/v1/products?$qs")->assertOk()->json('data'))->pluck('product.uuid')->sort()->values()->all();
    $sorted = fn (...$p) => collect($p)->map->uuid->sort()->values()->all();
    $check = function () use ($products, $sorted, $toyota, $honda, $flat, $house) {
        expect($products('vertical=vehicles'))->toBe($sorted($toyota, $honda))
            ->and($products('make=TOYOTA'))->toBe($sorted($toyota))
            ->and($products('year_min=2010'))->toBe($sorted($toyota))
            ->and($products('year_max=2010&fuel=diesel'))->toBe($sorted($honda))
            ->and($products('transmission=manual'))->toBe($sorted($honda))
            ->and($products('vertical=real_estate'))->toBe($sorted($flat, $house))
            ->and($products('purpose=rent'))->toBe($sorted($flat))
            ->and($products('rooms_min=4'))->toBe($sorted($house))
            ->and($products('area_min=100&property_type=apartment'))->toBe($sorted($flat))
            ->and($products('make=toyota&purpose=sale'))->toBe([])
            ->and($products('vertical=handicrafts'))->toBe([]);
    };
    $check();
    app()->instance(SearchEngine::class, new DatabaseEngine);
    $check();

    $this->getJson('/api/v1/products?fuel=steam')->assertStatus(422);
});

it('auctions carry details too: property auctions are sales, the VIN stays with the seller and moderators', function () {
    [$u, $t] = makeCustomer();
    $seller = bearer($t);
    $this->putJson('/api/v1/me/seller-profile', ['display_name' => 'Karim', 'province' => 'AF-KAB'], $seller)->assertCreated();
    $body = fn (string $slug, array $over = []) => array_merge([
        'title' => ['ps' => 'موټر', 'en' => 'Car for auction'], 'description' => ['ps' => 'ښه حالت لري', 'en' => 'In good condition'],
        'condition' => 'used', 'category_uuid' => categoryUuid($slug), 'province' => 'AF-KAB',
        'starting_price' => 100000, 'min_increment' => 5000, 'duration_hours' => 24,
    ], $over);

    $this->postJson('/api/v1/me/auctions', $body('real-estate', ['details' => propertyDetails()]), $seller)
        ->assertStatus(422)->assertJsonValidationErrors(['details.purpose']);

    $uuid = $this->postJson('/api/v1/me/auctions', $body('vehicles'), $seller)->assertCreated()->assertJsonPath('data.details', null)->json('data.uuid');
    $this->post("/api/v1/me/auctions/$uuid/images", ['image' => fakeJpeg()], $seller + ['Accept' => 'application/json'])->assertCreated();
    $this->postJson("/api/v1/me/auctions/$uuid/submit", [], $seller)->assertStatus(422)->assertJsonPath('code', 'AUCTION_DETAILS_REQUIRED');
    $this->patchJson("/api/v1/me/auctions/$uuid", ['details' => vehicleDetails()], $seller)->assertOk()
        ->assertJsonPath('data.details.vin', 'JTDBR32E720123456')->assertJsonPath('data.category.vertical', 'vehicles');
    $this->postJson("/api/v1/me/auctions/$uuid/submit", [], $seller)->assertOk();
    $admin = bearer(adminToken('admin_moderator'));
    $this->getJson("/api/v1/admin/auctions/$uuid", $admin)->assertOk()->assertJsonPath('data.details.vin', 'JTDBR32E720123456');
    $this->postJson("/api/v1/admin/auctions/$uuid/approve", [], $admin)->assertOk()->assertJsonPath('data.status', 'live');

    recordFixture('auction-vehicle', $this->getJson("/api/v1/auctions/$uuid"));
    $public = $this->getJson("/api/v1/auctions/$uuid")->assertOk()->assertJsonPath('data.details.make', 'Toyota')->json('data.details');
    expect($public)->not->toHaveKey('vin');
    $hits = fn (string $qs) => collect($this->getJson("/api/v1/auctions?$qs")->assertOk()->json('data'))->pluck('uuid')->all();
    expect($hits('make=toyota&year_min=2014'))->toBe([$uuid])
        ->and($hits('vertical=vehicles'))->toBe([$uuid])
        ->and($hits('make=honda'))->toBe([])
        ->and($hits('purpose=sale'))->toBe([]);
});

it('the database refuses details that break the rules', function () {
    $p = makeProduct(makeBusiness('approved')[0], 'draft', 'handicrafts');
    expect(fn () => DB::table('handicraft_details')->insert(['product_id' => $p->id, 'materials' => '{wool}', 'handmade' => false]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('handicraft_details')->insert(['materials' => '{wool}', 'handmade' => true]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('property_details')->insert(['product_id' => $p->id, 'purpose' => 'sale', 'property_type' => 'house',
        'area_m2' => 10, 'has_deed' => false, 'deed_type' => 'sharia']))->toThrow(QueryException::class);
});
