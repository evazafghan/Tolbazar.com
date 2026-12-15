<?php

use App\Modules\Delivery\Services\DeliveryCodes;
use Illuminate\Support\Facades\DB;

/*
 * The vendor website's team, money, ratings and special-category product screens (VENDOR_WEB.md §6, part 3b) read
 * these responses. A TolBazar courier delivers a cash order, the cash is handed in, the return window closes and the
 * sale settles; the owner asks for a payout, the customer rates the store and the store replies; the owner invites a
 * manager and staff and gives a member a role at a store; a vehicle is listed with its details. Checks the fields the
 * site relies on and, with RECORD_FIXTURES=1, saves them as client fixtures.
 */
it('serves the responses the vendor team, money, ratings and vehicle screens read', function () {
    [, $driverToken, $driver] = onlineDriver();
    [$shop, $customerToken, , $vo, $job] = readyDeliveryOrder();
    $customerId = (int) DB::table('orders')->join('vendor_orders', 'vendor_orders.order_id', '=', 'orders.id')
        ->where('vendor_orders.uuid', $vo['uuid'])->value('orders.user_id');
    // An established customer on their own address, so the comment is published without moderation.
    DB::table('users')->where('id', $customerId)->update(['created_at' => now()->subDays(60)]);
    DB::table('device_sessions')->where('user_id', $customerId)->update(['ip' => '10.77.0.'.($customerId % 250 + 1)]);
    takeOffer($driverToken);
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($driverToken))->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => DeliveryCodes::for($vo['uuid'])], bearer($driverToken))->assertOk();
    dispatchOutbox();
    $cod = (int) DB::table('delivery_jobs')->where('id', $job->id)->value('cod_amount');
    $this->postJson('/api/v1/admin/finance/cod-remittances', ['driver_uuid' => $driver->uuid, 'amount' => $cod],
        bearer(adminToken('admin_finance')) + idem())->assertCreated();
    $this->travel((int) config('tolbazar.orders.return_window_hours') + 1)->hours();
    $this->artisan('orders:complete-due')->assertSuccessful();
    dispatchOutbox();
    $this->travelBack();

    $h = bearer($shop['token']) + ['Accept-Language' => 'en'];
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}";

    // Money: the statement, a payout request (Idempotency-Key), the payouts list.
    $available = $this->getJson("$base/finance/statement", $h)->assertOk()->assertJsonPath('data.totals.completed_orders', 1)
        ->assertJsonPath('data.sales.0.vendor_order_uuid', $vo['uuid'])->json('data.available_for_payout.amount');
    expect($available)->toBeGreaterThan(0);
    $this->postJson("$base/finance/payouts", ['amount' => $available + 1], $h + idem())->assertStatus(422)->assertJsonPath('code', 'AMOUNT_EXCEEDS_BALANCE');
    $this->postJson("$base/finance/payouts", ['amount' => $available, 'note' => 'Weekly'], $h + idem())->assertCreated()->assertJsonPath('data.status', 'requested');
    recordFixture('vendor-statement', $this->getJson("$base/finance/statement", $h)->assertOk()->assertJsonPath('data.available_for_payout.amount', 0));
    recordFixture('vendor-payouts', $this->getJson("$base/finance/payouts", $h)->assertOk()->assertJsonPath('data.0.amount.amount', $available));

    // Ratings: the customer rates the store; the store replies once.
    $rating = $this->postJson('/api/v1/ratings', ['vendor_order' => $vo['uuid'], 'subject' => 'store', 'overall' => 4,
        'scores' => ['quality' => 5, 'packaging' => 3], 'comment' => 'Good phone, well packed.'], bearer($customerToken))->assertCreated()->json('data.uuid');
    $this->postJson("$base/ratings/$rating/response", ['body' => 'Thank you, come again.'], $h)->assertCreated()
        ->assertJsonPath('data.response.body', 'Thank you, come again.');
    $this->postJson("$base/ratings/$rating/response", ['body' => 'Again'], $h)->assertStatus(409)->assertJsonPath('code', 'RATING_RESPONSE_EXISTS');
    recordFixture('vendor-ratings', $this->getJson("$base/ratings", $h)->assertOk()->assertJsonPath('data.0.uuid', $rating)
        ->assertJsonPath('data.0.subject.store.uuid', $shop['store']->uuid)->assertJsonPath('data.0.status', 'published'));

    // Team: a manager and a staff member are invited; an active member gets a role at the store.
    $this->postJson("$base/members", ['phone' => '0781200001', 'role' => 'manager'], $h)->assertCreated()->assertJsonPath('data.status', 'invited');
    [, $active] = addMember($shop['business'], 'staff');
    $this->putJson("$base/stores/{$shop['store']->uuid}/staff/{$active->uuid}", ['role' => 'cashier'], $h)->assertOk();
    recordFixture('vendor-members', $this->getJson("$base/members", $h)->assertOk()->assertJsonCount(3, 'data'));
    recordFixture('vendor-store-staff', $this->getJson("$base/stores/{$shop['store']->uuid}/staff", $h)->assertOk()
        ->assertJsonPath('data.0.member_uuid', $active->uuid)->assertJsonPath('data.0.store_role', 'cashier'));

    // A vehicle with its details (Verticals).
    $vehicles = DB::table('categories')->where('vertical', 'vehicles')->orderBy('id')->value('uuid');
    $product = $this->postJson("$base/products", [
        'category_uuid' => $vehicles, 'name' => ['en' => 'Toyota Corolla 2015', 'ps' => 'ټویوټا کرولا'], 'condition' => 'used',
        'details' => ['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2015, 'mileage_km' => 120000, 'fuel' => 'petrol',
            'transmission' => 'automatic', 'plate_province' => 'AF-KAB', 'customs_cleared' => true],
    ], $h)->assertCreated()->json('data.uuid');
    recordFixture('vendor-product-vehicle', $this->getJson("$base/products/$product?include_translations=1", $h)->assertOk()
        ->assertJsonPath('data.category.vertical', 'vehicles')->assertJsonPath('data.details.make', 'Toyota'));
});
