<?php

use App\Modules\Delivery\Services\DeliveryCodes;
use App\Modules\Identity\Models\User;
use App\Modules\Orders\Services\PickupCodes;
use App\Modules\Ratings\Services\Aggregates;
use App\Modules\Ratings\Services\ContactFilter;
use Illuminate\Support\Facades\DB;

/*
 * Phase 12, Part A (RATING_SYSTEM.md): ratings are 1–5 feedback from customers on the stores and drivers
 * that served them. Not Stars: nothing here touches the Stars module.
 */

/** Gives $userId's sign-ins their own IP (test requests all come from 127.0.0.1, which links every account). */
function ownIp(int $userId): void
{
    DB::table('device_sessions')->where('user_id', $userId)->update(['ip' => '10.9.'.intdiv($userId, 250).'.'.($userId % 250 + 1)]);
}

/** A customer with their own IP whose account is old enough that a comment is not held for moderation. */
function ratingCustomer(): array
{
    [$u, $t] = makeCustomer();
    DB::table('users')->where('id', $u->id)->update(['created_at' => now()->subDays(60)]);
    ownIp($u->id);

    return [$u->refresh(), $t];
}

/** A pickup order handed over to $t's customer (not completed yet). Returns [order uuid, vendor order uuid]. */
function ratingPickupOrder(array $shop, string $t): array
{
    addToCart($t, $shop['offer'], 1);
    $q = test()->postJson('/api/v1/checkout/quote', [], bearer($t))->assertOk()->json('data');
    $o = test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data');
    $vo = $o['vendor_orders'][0]['uuid'];
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/$vo";
    test()->postJson("$base/accept", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/ready-for-pickup", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/pickup-confirm", ['code' => PickupCodes::for($vo)], bearer($shop['token']))->assertOk();

    return [$o['uuid'], $vo];
}

/** The return window passes and due store orders complete. */
function ratingCompleteDue(): void
{
    test()->travel((int) config('tolbazar.orders.return_window_hours') + 1)->hours();
    test()->artisan('orders:complete-due')->assertSuccessful();
    dispatchOutbox();
    test()->travelBack();
}

/** A platform-delivery order delivered by a TolBazar driver. Returns [shop, customer token, vendor order, job, driver row, driver token]. */
function ratingDeliveredOrder(): array
{
    [, $dt, $driver] = onlineDriver();
    DB::table('users')->where('id', $driver->user_id)->update(['name' => 'Wahid Noori']);
    [$shop, $t, $order, $vo, $job] = readyDeliveryOrder();
    $customerId = (int) DB::table('orders')->where('uuid', $order['uuid'])->value('user_id');
    DB::table('users')->where('id', $customerId)->update(['created_at' => now()->subDays(60)]);
    ownIp($customerId);
    takeOffer($dt);
    test()->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($dt))->assertOk();
    test()->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => DeliveryCodes::for($vo['uuid'])], bearer($dt))->assertOk();

    return [$shop, $t, $vo, $job, $driver, $dt];
}

it('scenario 18: a customer rates the store after the order completes, once, and may edit within the window', function () {
    [, $t] = ratingCustomer();
    $shop = makeShop();
    [, $vo] = ratingPickupOrder($shop, $t);
    $body = ['vendor_order' => $vo, 'subject' => 'store', 'overall' => 4, 'scores' => ['quality' => 5, 'packaging' => 3],
        'comment' => 'Good phone, well packed.'];

    // Handed over but still inside the return window: not yet.
    $this->postJson('/api/v1/ratings', $body, bearer($t))->assertStatus(403)->assertJsonPath('code', 'RATING_NOT_ELIGIBLE');
    $this->getJson('/api/v1/me/rating-opportunities', bearer($t))->assertOk()->assertJsonCount(0, 'data');

    ratingCompleteDue();
    $opps = $this->getJson('/api/v1/me/rating-opportunities', bearer($t))->assertOk()->json('data');
    expect($opps)->toHaveCount(1)->and($opps[0]['subject'])->toBe('store')->and($opps[0]['vendor_order']['uuid'])->toBe($vo)
        ->and($opps[0]['store']['slug'])->toBe($shop['store']->slug)->and($opps[0]['driver'])->toBeNull();

    // Phone numbers (also in Dari digits), links and unknown topics are refused.
    $this->postJson('/api/v1/ratings', ['comment' => 'Call me ۰۷۹۹ ۱۲۳ ۴۵۶'] + $body, bearer($t))->assertStatus(422)->assertJsonPath('code', 'RATING_COMMENT_CONTACT');
    $this->postJson('/api/v1/ratings', ['comment' => 'see www.example.com'] + $body, bearer($t))->assertStatus(422)->assertJsonPath('code', 'RATING_COMMENT_CONTACT');
    $this->postJson('/api/v1/ratings', ['scores' => ['speed' => 5]] + $body, bearer($t))->assertStatus(422)->assertJsonPath('code', 'RATING_CATEGORY_UNKNOWN');
    $this->postJson('/api/v1/ratings', ['overall' => 6] + $body, bearer($t))->assertStatus(422);

    $r = $this->postJson('/api/v1/ratings', $body, bearer($t))->assertCreated()->json('data');
    expect($r['status'])->toBe('published')->and($r['scores'])->toBe(['quality' => 5, 'packaging' => 3])
        ->and($r['subject']['store']['uuid'])->toBe($shop['store']->uuid)->and($r['can_edit'])->toBeTrue();
    $this->postJson('/api/v1/ratings', $body, bearer($t))->assertStatus(409)->assertJsonPath('code', 'RATING_EXISTS')->assertJsonPath('rating', $r['uuid']);
    $this->getJson('/api/v1/me/rating-opportunities', bearer($t))->assertOk()->assertJsonCount(0, 'data');

    // Aggregates on the store (after commit) and the public view.
    $store = DB::table('stores')->where('id', $shop['store']->id)->first();
    expect((float) $store->rating_avg)->toBe(4.0)->and((int) $store->rating_count)->toBe(1)
        ->and((float) $store->rating_score)->toBe(round((5 * 4 + 4) / 6, 2)); // the only rating is also the mean
    $pub = $this->getJson("/api/v1/stores/{$shop['store']->slug}/ratings")->assertOk();
    $pub->assertJsonPath('meta.summary.average', 4)->assertJsonPath('meta.summary.count', 1)
        ->assertJsonPath('meta.summary.distribution.4', 1)->assertJsonPath('data.0.comment', 'Good phone, well packed.')
        ->assertJsonPath('meta.summary.categories.0.code', 'quality');
    expect($pub->json('data.0'))->not->toHaveKeys(['status', 'subject', 'fraud_reasons'])
        ->and(json_encode($pub->json()))->not->toContain('+93');
    $this->getJson("/api/v1/stores/{$shop['store']->slug}", [])->assertOk()->assertJsonPath('data.rating.average', 4);

    // Edit within the window; another customer cannot.
    [, $other] = ratingCustomer();
    $this->patchJson("/api/v1/ratings/{$r['uuid']}", ['overall' => 2], bearer($other))->assertNotFound();
    $this->patchJson("/api/v1/ratings/{$r['uuid']}", ['overall' => 2, 'comment' => null], bearer($t))->assertOk()
        ->assertJsonPath('data.overall', 2)->assertJsonPath('data.comment', null)->assertJsonPath('data.edited', true)
        ->assertJsonPath('data.scores.quality', 5); // scores untouched when not sent
    expect((float) DB::table('stores')->where('id', $shop['store']->id)->value('rating_avg'))->toBe(2.0);
    $this->travel((int) config('tolbazar.ratings.edit_hours') + 1)->hours();
    $this->patchJson("/api/v1/ratings/{$r['uuid']}", ['overall' => 5], bearer($t))->assertStatus(409)->assertJsonPath('code', 'RATING_NOT_EDITABLE');
    $this->travelBack();

    // Someone else's order is not found; after the window it is closed.
    [, $vo2] = ratingPickupOrder($shop, $other);
    ratingCompleteDue();
    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo2] + $body, bearer($t))->assertNotFound();
    $this->travel((int) config('tolbazar.ratings.window_days') + 5)->days(); // completion was recorded 73 h ahead
    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo2] + $body, bearer($other))->assertStatus(409)->assertJsonPath('code', 'RATING_WINDOW_CLOSED');
    $this->getJson('/api/v1/me/rating-opportunities', bearer($other))->assertOk()->assertJsonCount(0, 'data');
})->group('scenario-18');

it('scenario 19: the customer rates the TolBazar driver separately from the store', function () {
    [$shop, $t, $vo, $job, $driver, $dt] = ratingDeliveredOrder();

    // Delivered: the driver can be rated now; the store only after completion.
    $opps = $this->getJson('/api/v1/me/rating-opportunities', bearer($t))->assertOk()->json('data');
    expect(array_column($opps, 'subject'))->toBe(['driver'])->and($opps[0]['driver'])->toBe(['name' => 'Wahid']);
    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'driver', 'overall' => 5,
        'scores' => ['quality' => 4]], bearer($t))->assertStatus(422)->assertJsonPath('code', 'RATING_CATEGORY_UNKNOWN');
    $d = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'driver', 'overall' => 5,
        'scores' => ['speed' => 5, 'behavior' => 4], 'comment' => 'Fast and polite'], bearer($t))->assertCreated()->json('data');
    expect($d['subject']['type'])->toBe('driver')->and($d['context']['type'])->toBe('delivery_job')->and($d['context']['uuid'])->toBe($job->uuid);
    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'store', 'overall' => 3], bearer($t))
        ->assertStatus(403)->assertJsonPath('code', 'RATING_NOT_ELIGIBLE');

    ratingCompleteDue();
    expect(array_column($this->getJson('/api/v1/me/rating-opportunities', bearer($t))->json('data'), 'subject'))->toBe(['store']);
    $s = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'store', 'overall' => 3], bearer($t))->assertCreated()->json('data');
    expect($s['uuid'])->not->toBe($d['uuid'])
        ->and(DB::table('ratings')->where('context_uuid', $vo['uuid'])->count())->toBe(1)
        ->and(DB::table('ratings')->where('context_uuid', $job->uuid)->count())->toBe(1);

    // Each subject has its own aggregate; the driver sees only a summary.
    expect((float) DB::table('drivers')->where('id', $driver->id)->value('rating_avg'))->toBe(5.0)
        ->and((float) DB::table('stores')->where('id', $shop['store']->id)->value('rating_avg'))->toBe(3.0);
    $sum = $this->getJson('/api/v1/driver/ratings', bearer($dt))->assertOk()->json('data');
    expect($sum['average'])->toEqual(5)->and($sum['count'])->toBe(1)
        ->and(array_column($sum['categories'], 'code'))->toBe(['speed', 'behavior'])
        ->and(json_encode($sum))->not->toContain('Fast and polite');
    $this->getJson('/api/v1/driver/ratings', bearer($t))->assertStatus(403);

    // The database refuses a store category on a driver rating.
    $storeCat = DB::table('rating_categories')->where('subject_type', 'store')->value('id');
    expect(fn () => DB::table('rating_scores')->insert(['rating_id' => DB::table('ratings')->where('uuid', $d['uuid'])->value('id'),
        'category_id' => $storeCat, 'score' => 3]))->toThrow(Exception::class);
})->group('scenario-19');

it('rates a store\'s own driver as a vendor driver, scoped to that business', function () {
    $zone = kabulZone();
    deliveryFeeRule($zone);
    [$customer, $t] = ratingCustomer();
    $address = makeAddress($customer);
    $shop = makeShop();
    enableVendorDelivery($shop['store']);
    $vd = $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/drivers",
        ['phone' => '0781112244', 'name' => 'Karim Zahir', 'vehicle_type' => 'motorcycle'], bearer($shop['token']))->assertCreated()->json('data');
    addToCart($t, $shop['offer'], 1);
    $q = $this->postJson('/api/v1/checkout/quote', ['address_id' => $address->uuid,
        'fulfillment' => [['store' => $shop['store']->uuid, 'method' => 'vendor_delivery']]], bearer($t))->assertOk()->json('data');
    $vo = $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated()->json('data.vendor_orders.0');
    vendorReady($shop, $vo['uuid']);
    dispatchOutbox();
    $job = DB::table('delivery_jobs')->where('deliverable_uuid', $vo['uuid'])->first();
    $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}/delivery/assign", ['driver' => $vd['uuid']], bearer($shop['token']))->assertOk();
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '+93781112244'])->assertStatus(202);
    $vt = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+93781112244', 'code' => lastOtp('+93781112244'), 'device' => device('driver')])->json('data.token');
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($vt))->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => DeliveryCodes::for($vo['uuid'])], bearer($vt))->assertOk();

    $opps = $this->getJson('/api/v1/me/rating-opportunities', bearer($t))->json('data');
    expect($opps[0]['driver']['name'])->toBe('Karim');
    $r = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'driver', 'overall' => 2, 'scores' => ['handling' => 2]], bearer($t))
        ->assertCreated()->json('data');
    expect($r['subject']['type'])->toBe('vendor_driver');
    $row = DB::table('ratings')->where('uuid', $r['uuid'])->first();
    expect((int) $row->business_id)->toBe($shop['business']->id)
        ->and((float) DB::table('vendor_drivers')->where('uuid', $vd['uuid'])->value('rating_avg'))->toBe(2.0);
    // Vendor-driver ratings are not store ratings: not in the store's list.
    $this->getJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/ratings", bearer($shop['token']))->assertOk()->assertJsonCount(0, 'data');
});

it('holds suspicious ratings for moderation and refuses ratings from the store\'s own people', function () {
    $shop = makeShop(stock: 50);
    // A brand-new account with a comment is held; without a comment it is published.
    [$freshUser, $fresh] = makeCustomer();
    ownIp($freshUser->id);
    [, $vo1] = ratingPickupOrder($shop, $fresh);
    [, $vo2] = ratingPickupOrder($shop, $fresh);
    // A member of the business buying from their own store.
    $staffUser = DB::table('users')->where('id', $shop['owner']->id)->first();
    $staffToken = tokenFor(User::query()->find($staffUser->id), 'customer');
    [, $vo3] = ratingPickupOrder($shop, $staffToken);
    ratingCompleteDue();

    $held = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo1, 'subject' => 'store', 'overall' => 1, 'comment' => 'Terrible'], bearer($fresh))
        ->assertCreated()->assertJsonPath('data.status', 'pending_moderation')->json('data');
    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo2, 'subject' => 'store', 'overall' => 5], bearer($fresh))
        ->assertCreated()->assertJsonPath('data.status', 'published');
    expect(json_decode(DB::table('ratings')->where('uuid', $held['uuid'])->value('fraud_reasons')))->toBe(['new_account'])
        ->and(DB::table('rating_moderation_logs')->where('action', 'auto_hold')->count())->toBe(1);
    // Held ratings are not public and not counted.
    $this->getJson("/api/v1/stores/{$shop['store']->slug}/ratings")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.summary.count', 1);
    expect((int) DB::table('stores')->where('id', $shop['store']->id)->value('rating_count'))->toBe(1);

    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo3, 'subject' => 'store', 'overall' => 5], bearer($staffToken))
        ->assertStatus(403)->assertJsonPath('code', 'RATING_OWN_STORE');

    // A customer sharing an IP with the store's owner: praise is held, criticism is not.
    [$linkedUser, $linked] = makeCustomer();
    DB::table('users')->where('id', $linkedUser->id)->update(['created_at' => now()->subDays(60)]);
    $lvos = [ratingPickupOrder($shop, $linked)[1], ratingPickupOrder($shop, $linked)[1]];
    ratingCompleteDue();
    $praise = $this->postJson('/api/v1/ratings', ['vendor_order' => $lvos[0], 'subject' => 'store', 'overall' => 5], bearer($linked))
        ->assertCreated()->assertJsonPath('data.status', 'pending_moderation')->json('data.uuid');
    expect(json_decode(DB::table('ratings')->where('uuid', $praise)->value('fraud_reasons')))->toBe(['linked_account']);
    $this->postJson('/api/v1/ratings', ['vendor_order' => $lvos[1], 'subject' => 'store', 'overall' => 2], bearer($linked))
        ->assertCreated()->assertJsonPath('data.status', 'published');

    // Velocity: past the daily limit, the next one is held.
    config(['tolbazar.ratings.daily_limit' => 2]);
    [, $busy] = ratingCustomer();
    $vos = [ratingPickupOrder($shop, $busy)[1], ratingPickupOrder($shop, $busy)[1], ratingPickupOrder($shop, $busy)[1]];
    ratingCompleteDue();
    foreach ($vos as $i => $vo) {
        $this->postJson('/api/v1/ratings', ['vendor_order' => $vo, 'subject' => 'store', 'overall' => 5], bearer($busy))
            ->assertCreated()->assertJsonPath('data.status', $i < 2 ? 'published' : 'pending_moderation');
    }
});

it('reports hold a rating; moderators publish, hide, restore and remove it, with a log that cannot change', function () {
    $shop = makeShop();
    [, $t] = ratingCustomer();
    [, $vo] = ratingPickupOrder($shop, $t);
    ratingCompleteDue();
    $uuid = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo, 'subject' => 'store', 'overall' => 1, 'comment' => 'Rude staff'], bearer($t))
        ->assertCreated()->json('data.uuid');

    $reporters = [];
    for ($i = 0; $i < 3; $i++) {
        [, $rt] = makeCustomer();
        $reporters[] = $rt;
        $this->postJson("/api/v1/ratings/$uuid/report", ['reason' => 'abusive'], bearer($rt))->assertCreated();
        expect(DB::table('ratings')->where('uuid', $uuid)->value('status'))->toBe($i < 2 ? 'published' : 'pending_moderation');
    }
    $this->postJson("/api/v1/ratings/$uuid/report", ['reason' => 'spam'], bearer($reporters[0]))->assertStatus(409)->assertJsonPath('code', 'RATING_REPORTED');
    $this->postJson("/api/v1/ratings/$uuid/report", ['reason' => 'nonsense'], bearer($reporters[0]))->assertStatus(422);
    expect((int) DB::table('stores')->where('id', $shop['store']->id)->value('rating_count'))->toBe(0);

    // Only moderators; a reason is required.
    $this->getJson('/api/v1/admin/ratings?reported=1', bearer(adminToken('admin_finance')))->assertStatus(403);
    $mod = adminToken('admin_moderator');
    $res = $this->getJson('/api/v1/admin/ratings?reported=1', bearer($mod))->assertOk();
    recordFixture('admin-ratings', $res);
    $list = $res->json('data');
    expect($list)->toHaveCount(1)->and($list[0]['open_reports'])->toBe(3)->and($list[0]['rater']['uuid'])->not->toBeNull();
    $this->postJson("/api/v1/admin/ratings/$uuid/publish", [], bearer($mod))->assertStatus(422);
    $this->postJson("/api/v1/admin/ratings/$uuid/restore", ['reason' => 'x'], bearer($mod))->assertStatus(409)->assertJsonPath('code', 'RATING_STATUS_CONFLICT');

    $this->postJson("/api/v1/admin/ratings/$uuid/publish", ['reason' => 'Honest complaint'], bearer($mod))->assertOk()->assertJsonPath('data.status', 'published');
    $this->postJson("/api/v1/admin/ratings/$uuid/reports/dismiss", ['reason' => 'Not abusive'], bearer($mod))->assertOk()->assertJsonPath('data.closed', 3);
    expect((int) DB::table('stores')->where('id', $shop['store']->id)->value('rating_count'))->toBe(1);
    $this->postJson("/api/v1/admin/ratings/$uuid/hide", ['reason' => 'Check with the store'], bearer($mod))->assertOk()->assertJsonPath('data.status', 'hidden');
    $this->getJson("/api/v1/stores/{$shop['store']->slug}/ratings")->assertOk()->assertJsonCount(0, 'data');
    $this->postJson("/api/v1/admin/ratings/$uuid/restore", ['reason' => 'Store confirmed'], bearer($mod))->assertOk()->assertJsonPath('data.status', 'published');
    $this->postJson("/api/v1/admin/ratings/$uuid/remove", ['reason' => 'Personal details'], bearer($mod))->assertOk()->assertJsonPath('data.status', 'removed');
    $this->postJson("/api/v1/admin/ratings/$uuid/restore", ['reason' => 'x'], bearer($mod))->assertStatus(409);
    // The rater no longer sees it as editable; a removed rating cannot be edited or reported.
    $this->patchJson("/api/v1/ratings/$uuid", ['overall' => 3], bearer($t))->assertNotFound();
    $this->postJson("/api/v1/ratings/$uuid/report", ['reason' => 'spam'], bearer($t))->assertNotFound();

    $actions = DB::table('rating_moderation_logs')->orderBy('id')->pluck('action')->all();
    expect($actions)->toBe(['auto_hold', 'publish', 'dismiss_reports', 'hide', 'restore', 'remove'])
        ->and(DB::table('audit_logs')->where('action', 'ratings.remove')->exists())->toBeTrue();
    // The database guards: log append-only, ratings never deleted, removed stays removed.
    $id = DB::table('ratings')->where('uuid', $uuid)->value('id');
    expect(fn () => DB::table('rating_moderation_logs')->where('rating_id', $id)->update(['reason' => 'edited']))->toThrow(Exception::class);
    expect(fn () => DB::table('ratings')->where('id', $id)->delete())->toThrow(Exception::class);
    expect(fn () => DB::table('ratings')->where('id', $id)->update(['status' => 'published']))->toThrow(Exception::class);
    expect(fn () => DB::table('ratings')->where('id', $id)->update(['subject_id' => 999]))->toThrow(Exception::class);
});

it('a store replies once; other businesses get 404 and staff cannot reply', function () {
    $shop = makeShop();
    $other = makeShop();
    [, $t] = ratingCustomer();
    [, $vo] = ratingPickupOrder($shop, $t);
    ratingCompleteDue();
    $uuid = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo, 'subject' => 'store', 'overall' => 3, 'comment' => 'Slow to prepare'], bearer($t))
        ->assertCreated()->json('data.uuid');
    $b = $shop['business']->uuid;

    $list = $this->getJson("/api/v1/vendor/businesses/$b/ratings", bearer($shop['token']))->assertOk()->json('data');
    expect($list)->toHaveCount(1)->and($list[0]['uuid'])->toBe($uuid)->and($list[0])->not->toHaveKey('fraud_reasons');
    $this->getJson("/api/v1/vendor/businesses/$b/ratings?store={$shop['store']->uuid}", bearer($shop['token']))->assertOk()->assertJsonCount(1, 'data');

    // Tenancy: the other business sees nothing of it and cannot reply (404, not 403).
    $this->getJson("/api/v1/vendor/businesses/{$other['business']->uuid}/ratings", bearer($other['token']))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/vendor/businesses/$b/ratings", bearer($other['token']))->assertNotFound();
    $this->postJson("/api/v1/vendor/businesses/{$other['business']->uuid}/ratings/$uuid/response", ['body' => 'Sorry'], bearer($other['token']))->assertNotFound();
    $this->getJson("/api/v1/vendor/businesses/$b/ratings?store={$other['store']->uuid}", bearer($shop['token']))->assertNotFound();

    [, , $staffToken] = addMember($shop['business'], 'staff');
    $this->getJson("/api/v1/vendor/businesses/$b/ratings", bearer($staffToken))->assertOk();
    $this->postJson("/api/v1/vendor/businesses/$b/ratings/$uuid/response", ['body' => 'Sorry'], bearer($staffToken))
        ->assertStatus(403)->assertJsonPath('code', 'VENDOR_ROLE_FORBIDDEN');

    $this->postJson("/api/v1/vendor/businesses/$b/ratings/$uuid/response", ['body' => 'Call us on 0799123456'], bearer($shop['token']))
        ->assertStatus(422)->assertJsonPath('code', 'RATING_COMMENT_CONTACT');
    $this->postJson("/api/v1/vendor/businesses/$b/ratings/$uuid/response", ['body' => 'Sorry, we have added staff.'], bearer($shop['token']))
        ->assertCreated()->assertJsonPath('data.response.body', 'Sorry, we have added staff.');
    $this->postJson("/api/v1/vendor/businesses/$b/ratings/$uuid/response", ['body' => 'Again'], bearer($shop['token']))
        ->assertStatus(409)->assertJsonPath('code', 'RATING_RESPONSE_EXISTS');
    $this->getJson("/api/v1/stores/{$shop['store']->slug}/ratings")->assertJsonPath('data.0.response.body', 'Sorry, we have added staff.');

    // A store cannot change the rating itself: there is no write path, and a moderator can hide the reply.
    $mod = adminToken('admin_moderator');
    $this->postJson("/api/v1/admin/ratings/$uuid/hide_response", ['reason' => 'Off topic'], bearer($mod))->assertOk();
    $this->getJson("/api/v1/stores/{$shop['store']->slug}/ratings")->assertJsonPath('data.0.response', null);
})->group('scenario-22');

it('aggregates use a Bayesian score, and ratings:recompute heals drift', function () {
    config(['tolbazar.ratings.prior_weight' => 5]);
    $agg = app(Aggregates::class);
    expect(round($agg->bayesian(5, 1, 4.0), 4))->toBe(round((5 * 4 + 5) / 6, 4))
        ->and(round($agg->bayesian(450, 100, 4.0), 2))->toBe(round((20 + 450) / 105, 2));

    $shop = makeShop(stock: 50);
    [, $t] = ratingCustomer();
    $vos = [ratingPickupOrder($shop, $t)[1], ratingPickupOrder($shop, $t)[1]];
    ratingCompleteDue();
    foreach ([5, 3] as $i => $overall) {
        $this->postJson('/api/v1/ratings', ['vendor_order' => $vos[$i], 'subject' => 'store', 'overall' => $overall], bearer($t))->assertCreated();
    }
    DB::table('stores')->where('id', $shop['store']->id)->update(['rating_avg' => null, 'rating_count' => 0, 'rating_score' => null]);
    $this->artisan('ratings:recompute')->assertSuccessful();
    $s = DB::table('stores')->where('id', $shop['store']->id)->first();
    expect((float) $s->rating_avg)->toBe(4.0)->and((int) $s->rating_count)->toBe(2)->and((float) $s->rating_score)->toBe(4.0);
});

it('the contact filter catches phones, links and e-mails but not ordinary text', function () {
    expect(ContactFilter::hasContact('+93 799 123 456'))->toBeTrue()
        ->and(ContactFilter::hasContact('۰۷۹۹۱۲۳۴۵۶'))->toBeTrue()
        ->and(ContactFilter::hasContact('visit tolbazar-deals.af now'))->toBeTrue()
        ->and(ContactFilter::hasContact('mail me a@b.co'))->toBeTrue()
        ->and(ContactFilter::hasContact('Arrived in 25 minutes, 2 items, 10/10'))->toBeFalse()
        ->and(ContactFilter::hasContact('ښه خدمت، مننه'))->toBeFalse();
});

it('keeps Ratings and Stars independent (rule 6)', function () {
    $root = dirname(__DIR__, 3).'/app/Modules';
    $scan = function (string $module, string $needle) use ($root) {
        $hits = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$module", FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() === 'php' && preg_match($needle, file_get_contents($f->getPathname()))) {
                $hits[] = $f->getFilename();
            }
        }

        return $hits;
    };
    expect($scan('Ratings', '/Modules\\\\Stars\\\\|star_(?:transactions|lots|rules|reward|wallet)|customer_star_wallets|coupons/'))->toBe([])
        ->and($scan('Stars', '/Modules\\\\Ratings\\\\|rating_(?:categories|scores|responses|reports|moderation)|table\(\'ratings\'\)|FROM ratings/'))->toBe([]);
});

it('records the customer rating responses for the web and app contracts', function () {
    [$shop, $t, $vo, , $driver] = ratingDeliveredOrder();
    $customer = DB::table('vendor_orders as v')->join('orders as o', 'o.id', '=', 'v.order_id')->where('v.uuid', $vo['uuid'])->value('o.user_id');
    DB::table('users')->where('id', $customer)->update(['name' => 'Ahmad Karimi']);
    $en = ['Accept-Language' => 'en'];
    ratingCompleteDue();

    $opps = $this->getJson('/api/v1/me/rating-opportunities', bearer($t) + $en)->assertOk();
    expect(array_column($opps->json('data'), 'subject'))->toBe(['store', 'driver']);
    $rating = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'store', 'overall' => 4,
        'scores' => ['quality' => 5, 'communication' => 4, 'packaging' => 4, 'preparation' => 3],
        'comment' => 'Genuine product, but it took a while to prepare.'], bearer($t) + $en)->assertCreated();
    $problem = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'store', 'overall' => 4], bearer($t) + $en)
        ->assertStatus(409);
    $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/ratings/{$rating->json('data.uuid')}/response",
        ['body' => 'Thank you! We are adding staff for busy hours.'], bearer($shop['token']))->assertCreated();
    $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'driver', 'overall' => 5,
        'scores' => ['speed' => 5, 'behavior' => 5]], bearer($t) + $en)->assertCreated();
    $mine = $this->getJson('/api/v1/me/ratings', bearer($t) + $en)->assertOk();
    $public = $this->getJson("/api/v1/stores/{$shop['store']->slug}/ratings", $en)->assertOk();
    expect($public->json('data.0.rater.name'))->toBe('Ahmad K.')->and($mine->json('data'))->toHaveCount(2);

    recordFixture('rating-opportunities', $opps);
    recordFixture('rating', $rating);
    recordFixture('my-ratings', $mine);
    recordFixture('store-ratings', $public);
    recordFixture('rating-problem', $problem);
});
