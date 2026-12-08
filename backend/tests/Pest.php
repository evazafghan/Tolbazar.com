<?php

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserAddress;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Inventory\Services\OfferEvents;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Shared\Outbox\OutboxDispatcher;
use App\Modules\Shared\Sms\SmsSender;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Models\Store;
use App\Modules\Vendor\Models\VendorDeliverySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit', 'Arch');
// Real parallel processes need committed data, so these tests manage their own cleanup.
pest()->extend(TestCase::class)->in('Concurrency');

/** Issues a real Sanctum token + device session for $user in $app. */
function tokenFor(User $user, string $app = 'customer', ?string $method = null): string
{
    $method ??= in_array('password', config("tolbazar.apps.$app.login"), true) ? 'password' : 'otp';

    return app(TokenIssuer::class)->issue($user, $app, ['name' => 'test device', 'platform' => 'android'], Request::create('/'), $method)['token'];
}

function bearer(string $token): array
{
    return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
}

/** The OTP code from the last SMS sent to $phone (array SMS driver, tests only). */
function lastOtp(string $phone): ?string
{
    $msg = app(SmsSender::class)->lastTo($phone);

    return $msg && preg_match('/(?<!\d)(\d{6})(?!\d)/', $msg, $m) ? $m[1] : null;
}

function device(string $app = 'customer'): array
{
    return ['app' => $app, 'name' => 'Pixel', 'platform' => 'android'];
}

/** TEST ONLY: an approved-or-other business with an owner (password set) and a token for the vendor app. */
function makeBusiness(string $status = 'draft', ?User $owner = null): array
{
    $owner ??= User::factory()->withRole('customer')->create();
    if ($owner->password === null) {
        $owner->forceFill(['password' => 'Owner-pass-123'])->save();
    }
    $b = new Business([
        'legal_name' => 'Test Traders '.Str::random(4), 'display_name' => ['ps' => 'ازمویښتي پلورنځی', 'en' => 'Test Shop'],
        'type' => 'sole_trader', 'phone' => '+93700000000', 'province_id' => 1,
    ]);
    $b->owner_user_id = $owner->id;
    $b->status = $status;
    if ($status === 'approved') {
        $b->approved_at = now();
    }
    if (in_array($status, ['rejected', 'suspended'], true)) {
        $b->status_reason = 'test';
    }
    $b->save();
    BusinessMember::query()->create(['business_id' => $b->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);

    return [$b, $owner, tokenFor($owner, 'vendor', 'password')];
}

/** TEST ONLY: adds an active member with $role and returns [user, member, token]. */
function addMember(Business $b, string $role): array
{
    $u = User::factory()->withRole('customer')->create();
    $u->forceFill(['password' => 'Member-pass-123'])->save();
    $m = BusinessMember::query()->create(['business_id' => $b->id, 'user_id' => $u->id, 'role' => $role, 'status' => 'active', 'joined_at' => now()]);

    return [$u, $m, tokenFor($u, 'vendor', 'password')];
}

function storePayload(array $over = []): array
{
    return array_merge([
        'name' => ['ps' => 'د کابل څانګه', 'en' => 'Kabul Branch'],
        'slug' => 'kabul-branch-'.strtolower(Str::random(5)),
        'phone' => '0700000001', 'province_code' => 'AF-KAB', 'address_text' => 'Shahr-e Naw, near the park',
        'location' => ['lat' => 34.53, 'lng' => 69.17],
    ], $over);
}

function weekHours(): array
{
    return array_map(fn ($d) => $d === 6
        ? ['weekday' => 6, 'is_closed' => true]
        : ['weekday' => $d, 'is_closed' => false, 'opens_at' => '08:00', 'closes_at' => '20:00'], range(0, 6));
}

function adminToken(string $role = 'admin_ops'): string
{
    $admin = User::factory()->withRole($role)->create();

    return tokenFor($admin, 'web_admin');
}

/**
 * A real uploaded file (not UploadedFile::fake(), whose MIME type is guessed from the
 * file name), so tests exercise content-based MIME detection.
 */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function fakePdf(string $name = 'licence.pdf'): UploadedFile
{
    return realUpload($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/** A real JPEG (GD), so image processing runs on genuine input. */
function fakeJpeg(int $w = 800, int $h = 600, string $name = 'photo.jpg'): UploadedFile
{
    $img = imagecreatetruecolor($w, $h);
    imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocate($img, 200, 60, 40));
    ob_start();
    imagejpeg($img, null, 85);

    return realUpload($name, (string) ob_get_clean());
}

/** TEST ONLY: an active store (pickup) of $b, inserted directly. */
function makeStore(Business $b, string $status = 'active', array $over = []): Store
{
    $s = new Store(array_merge([
        'name' => ['ps' => 'د کابل پلورنځی', 'en' => 'Kabul Store'], 'slug' => 'store-'.strtolower(Str::random(8)),
        'phone' => '+93700000001', 'province_id' => 1, 'address_text' => 'Shahr-e Naw', 'supports_pickup' => true,
    ], $over));
    $s->business_id = $b->id;
    $s->status = $status;
    $s->setPoint(34.53, 69.17);
    $s->save();

    return $s->refresh();
}

/** TEST ONLY: a product of $b in $categorySlug with one default variant, in $status. */
function makeProduct(Business $b, string $status = 'approved', string $categorySlug = 'electronics', array $name = ['ps' => 'ګرځنده تلیفون', 'en' => 'Mobile Phone X']): Product
{
    $p = new Product(['name' => $name, 'condition' => 'new', 'brand' => 'Acme']);
    $p->business_id = $b->id;
    $p->category_id = DB::table('categories')->where('slug', $categorySlug)->value('id');
    $p->slug = 'p-'.strtolower(Str::random(8));
    $p->forceFill(['status' => $status, 'approved_at' => $status === 'approved' ? now() : null, 'status_reason' => $status === 'rejected' ? 'test' : null])->save();
    $v = new ProductVariant(['sku' => 'SKU-'.strtoupper(Str::random(6)), 'is_default' => true]);
    $v->product_id = $p->id;
    $v->save();

    return $p->refresh();
}

/** TEST ONLY: an offer of the product's default variant at $store with $stock units (via a real movement). */
function makeOffer(Store $store, Product $p, int $price = 50000, int $stock = 10): StoreProduct
{
    return DB::transaction(function () use ($store, $p, $price, $stock) {
        $o = new StoreProduct(['price_amount' => $price, 'currency' => 'AFN']);
        $o->forceFill(['business_id' => $store->business_id, 'store_id' => $store->id, 'product_id' => $p->id,
            'variant_id' => $p->variants()->where('is_default', true)->value('id')])->save();
        Inventory::query()->create(['store_product_id' => $o->id]);
        if ($stock > 0) {
            app(StockService::class)->move($o, 'receive', $stock, null, 'test');
        }
        OfferEvents::changed($o);

        return $o->refresh();
    });
}

/** Runs outbox consumers (search projection etc.) as the scheduler would. */
function dispatchOutbox(): void
{
    app(OutboxDispatcher::class)->dispatchPending(1000);
}

/** TEST ONLY: a customer and a customer-app token. */
function makeCustomer(): array
{
    $u = User::factory()->withRole('customer')->create();

    return [$u, tokenFor($u, 'customer')];
}

/** TEST ONLY: a saved address of $u (default Kabul, ~1.4 km from makeStore's point). */
function makeAddress(User $u, float $lat = 34.54, float $lng = 69.18): UserAddress
{
    $a = new UserAddress(['recipient_name' => 'Ahmad', 'recipient_phone' => '+93790000001', 'province_id' => 1,
        'landmark' => 'Behind the blue mosque', 'address_line' => 'Street 3, house 12', 'label' => 'Home']);
    $a->user_id = $u->id;
    $a->setPoint($lat, $lng);
    $a->save();

    return $a->refresh();
}

/** TEST ONLY: turns on vendor-run delivery for $store (flat fee by default). */
function enableVendorDelivery(Store $store, array $over = []): void
{
    $d = VendorDeliverySetting::query()->find($store->id) ?? new VendorDeliverySetting;
    $d->store_id = $store->id;
    $d->forceFill(array_merge(['is_enabled' => true, 'fee_mode' => 'flat', 'flat_fee_amount' => 5000, 'max_distance_km' => 10,
        'delivery_time_min' => 30, 'delivery_time_max' => 60], $over))->save();
}

/** TEST ONLY: an approved business with an active store and one in-stock offer. */
function makeShop(int $price = 50000, int $stock = 10, array $storeOver = []): array
{
    [$b, $owner, $token] = makeBusiness('approved');
    $store = makeStore($b, 'active', $storeOver);
    $offer = makeOffer($store, makeProduct($b), $price, $stock);

    return ['business' => $b, 'store' => $store, 'offer' => $offer, 'owner' => $owner, 'token' => $token];
}

function addToCart(string $token, StoreProduct $offer, int $qty): void
{
    test()->putJson("/api/v1/cart/items/{$offer->uuid}", ['qty' => $qty], bearer($token))->assertSuccessful();
}

function idem(): array
{
    return ['Idempotency-Key' => (string) Str::uuid()];
}

/** A platform driver (Delivery `drivers` row) for $user; approved by default. Returns the row. */
function platformDriver(User $user, array $attributes = []): object
{
    $uuid = (string) Str::uuid7();
    DB::table('drivers')->insert($attributes + [
        'uuid' => $uuid, 'user_id' => $user->id, 'status' => 'approved',
        'province_id' => DB::table('provinces')->where('code', 'AF-KAB')->value('id'),
        'vehicle_type' => 'motorcycle',
    ]);

    return DB::table('drivers')->where('uuid', $uuid)->first();
}

/** TEST ONLY: an active delivery zone (a box around central Kabul, incl. makeStore/makeAddress points). */
function kabulZone(float $south = 34.45, float $west = 69.05, float $north = 34.62, float $east = 69.30): int
{
    $poly = json_encode(['type' => 'Polygon', 'coordinates' => [[[$west, $south], [$east, $south], [$east, $north], [$west, $north], [$west, $south]]]]);
    DB::insert("INSERT INTO delivery_zones (uuid, province_id, name, area)
        VALUES (?, 1, '{\"ps\":\"کابل\",\"fa\":\"کابل\",\"en\":\"Kabul\"}', ST_Multi(ST_GeomFromGeoJSON(?))::geography)", [(string) Str::uuid7(), $poly]);

    return (int) DB::table('delivery_zones')->max('id');
}

/** TEST ONLY: a platform delivery fee rule (amounts in minor units). */
function deliveryFeeRule(?int $zoneId, array $over = []): object
{
    $uuid = (string) Str::uuid7();
    DB::table('delivery_fee_rules')->insert($over + [
        'uuid' => $uuid, 'zone_id' => $zoneId, 'base_amount' => 5000, 'per_km_amount' => 2000, 'min_amount' => 6000,
        'max_amount' => 40000, 'surge_bps' => 0, 'platform_commission_bps' => 2000,
    ]);

    return DB::table('delivery_fee_rules')->where('uuid', $uuid)->first();
}

/** TEST ONLY: an approved, online platform driver reporting a fresh position. Returns [user, token, driver row]. */
function onlineDriver(float $lat = 34.531, float $lng = 69.171, array $over = []): array
{
    $u = User::factory()->create();
    $d = platformDriver($u, $over + ['availability' => 'online']);
    DB::update('UPDATE drivers SET last_location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, last_location_at = now() - interval \'30 seconds\' WHERE id = ?', [$lng, $lat, $d->id]);

    return [$u, tokenFor($u, 'driver'), $d];
}

/** Vendor moves its order to ready (or ready_for_pickup) through the real endpoints. */
function vendorReady(array $shop, string $voUuid, bool $pickup = false): void
{
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/$voUuid";
    test()->postJson("$base/accept", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/preparing", [], bearer($shop['token']))->assertOk();
    test()->postJson($pickup ? "$base/ready-for-pickup" : "$base/ready", [], bearer($shop['token']))->assertOk();
}

function voStatus(string $uuid): string
{
    return DB::table('vendor_orders')->where('uuid', $uuid)->value('status');
}

/** A placed platform- or vendor-delivery order made ready; returns [shop, customer token, order, vendor order, job row]. */
function readyDeliveryOrder(string $method = 'platform_delivery'): array
{
    $zone = kabulZone();
    deliveryFeeRule($zone);
    [$customer, $t] = makeCustomer();
    $address = makeAddress($customer);
    $shop = makeShop(storeOver: ['supports_platform_delivery' => true]);
    if ($method === 'vendor_delivery') {
        enableVendorDelivery($shop['store']);
    }
    addToCart($t, $shop['offer'], 1);
    $q = test()->postJson('/api/v1/checkout/quote', ['address_id' => $address->uuid,
        'fulfillment' => [['store' => $shop['store']->uuid, 'method' => $method]]], bearer($t))->assertOk()->json('data');
    $order = test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated()->json('data');
    $vo = $order['vendor_orders'][0];
    vendorReady($shop, $vo['uuid']);
    dispatchOutbox();

    return [$shop, $t, $order, $vo, DB::table('delivery_jobs')->where('deliverable_uuid', $vo['uuid'])->first()];
}

function takeOffer(string $driverToken): array
{
    $uuid = test()->getJson('/api/v1/driver/offers', bearer($driverToken))->assertOk()->json('data.0.uuid');

    return test()->postJson("/api/v1/driver/offers/$uuid/accept", [], bearer($driverToken))->assertOk()->json('data');
}

/**
 * Saves a real API response as a client fixture (web/packages/api-client/fixtures/en) when the
 * suite runs with RECORD_FIXTURES=1, for responses the demo-data recorder cannot reach (e.g. a
 * delivery on its way). Phone numbers are masked like the recorder does.
 */
function recordFixture(string $name, array|TestResponse $body): void
{
    if (! env('RECORD_FIXTURES')) {
        return;
    }
    $file = base_path("../web/packages/api-client/fixtures/en/{$name}.json");
    // From a response, decode to objects so empty JSON objects stay {} (not []).
    $data = is_array($body) ? $body : json_decode($body->getContent());
    $mask = function ($v) use (&$mask) {
        if (is_array($v) || is_object($v)) {
            foreach ($v as $k => $item) {
                $item = in_array($k, ['recipient_phone', 'phone'], true) && is_string($item) ? '+93700000000' : $mask($item);
                is_array($v) ? $v[$k] = $item : $v->$k = $item;
            }
        }

        return $v;
    };
    file_put_contents($file, json_encode($mask($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
}

/** Concurrency tests commit real rows (two processes); this clears them again. Test database only. */
function wipeCommittedTestData(): void
{
    if (str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
        // TRUNCATE skips the append-only row triggers; CASCADE follows every FK to users.
        DB::statement('TRUNCATE users, outbox_events, processed_events, idempotency_keys, personal_access_tokens, audit_logs RESTART IDENTITY CASCADE');
    }
}
