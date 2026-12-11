<?php

use App\Modules\Finance\Services\Account;
use App\Modules\Identity\Models\User;
use App\Modules\Orders\Services\PickupCodes;
use App\Modules\Shared\Outbox\OutboxDispatcher;
use App\Modules\Stars\Services\StarEarner;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Phase 11 (STARS_ENGINE.md): acceptance scenarios 14 (Stars after an eligible purchase),
 * 15 (admin awards Stars), 16 (duplicate events add no Stars) and 17 (customer redeems a reward),
 * with coupons at checkout, finance, expiry, reconciliation, frozen wallets and four-eyes rules.
 * No reward economics are built in: every rule and reward here is created by the test.
 */

/** Two different admins with stars.manage: [headers A, headers B]. */
function starAdmins(string $role = 'admin_ops'): array
{
    return array_map(fn () => bearer(tokenFor(User::factory()->withRole($role)->create(), 'web_admin')), [1, 2]);
}

/** Proposes a Stars rule as $a, approves it as $b; returns its uuid. */
function starRule(array $a, array $b, array $body): string
{
    $uuid = test()->postJson('/api/v1/admin/stars/rules', $body + ['note' => 'Pilot rule'], $a)
        ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.uuid');
    test()->postJson("/api/v1/admin/stars/rules/$uuid/approve", [], $b)->assertOk()->assertJsonPath('data.status', 'active');

    return $uuid;
}

/** An approved coupon reward; returns its uuid. */
function starReward(array $a, array $b, array $body = []): string
{
    $uuid = test()->postJson('/api/v1/admin/stars/rewards', $body + [
        'name' => ['ps' => 'د ۱۰۰ افغانیو کوپون', 'en' => '100 AFN off'], 'cost_stars' => 50, 'value_amount' => 10000, 'valid_days' => 30,
    ], $a)->assertCreated()->json('data.uuid');
    test()->postJson("/api/v1/admin/stars/rewards/$uuid/approve", [], $b)->assertOk()->assertJsonPath('data.status', 'active');

    return $uuid;
}

/** Awards $stars to $user through an approved adjustment (scenario 15's path). */
function starAward(array $a, array $b, User $user, int $stars): void
{
    $adj = test()->postJson('/api/v1/admin/stars/adjustments', ['customer' => $user->uuid, 'direction' => 'award', 'stars' => $stars,
        'reason' => 'Goodwill for a late delivery'], $a)->assertCreated()->json('data.uuid');
    test()->postJson("/api/v1/admin/stars/adjustments/$adj/approve", [], $b)->assertOk();
}

/** A pickup order of $shop placed and handed over (optionally with a coupon); returns [order uuid, vendor order uuid]. */
function starsPickupOrder(array $shop, string $t, int $qty = 1, ?string $coupon = null): array
{
    if ($qty > 0) {
        addToCart($t, $shop['offer'], $qty);
    }
    $q = test()->postJson('/api/v1/checkout/quote', array_filter(['coupon' => $coupon]), bearer($t))->assertOk()->json('data');
    $o = test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data');
    $vo = $o['vendor_orders'][0]['uuid'];
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/$vo";
    test()->postJson("$base/accept", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/ready-for-pickup", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/pickup-confirm", ['code' => PickupCodes::for($vo)], bearer($shop['token']))->assertOk();

    return [$o['uuid'], $vo];
}

/** The return window passes: due orders complete and their events are consumed. */
function starsCompleteDue(): void
{
    test()->travel((int) config('tolbazar.orders.return_window_hours') + 1)->hours();
    test()->artisan('orders:complete-due')->assertSuccessful();
    dispatchOutbox();
    test()->travelBack();
}

/**
 * TEST ONLY: moves Stars time back by $days. Stars decide due dates with the database clock,
 * which travel() does not move, so the rows are aged instead (as the auction tests do).
 */
function starsAge(int $userId, int $days): void
{
    DB::transaction(function () use ($userId, $days) {
        DB::statement('ALTER TABLE star_transactions DISABLE TRIGGER star_transactions_guard');
        DB::update('UPDATE star_transactions SET available_at = available_at - make_interval(days => ?) WHERE user_id = ?', [$days, $userId]);
        DB::statement('ALTER TABLE star_transactions ENABLE TRIGGER star_transactions_guard');
        DB::update('UPDATE star_lots SET expires_at = expires_at - make_interval(days => ?) WHERE user_id = ?', [$days, $userId]);
        DB::update('UPDATE coupons SET expires_at = expires_at - make_interval(days => ?) WHERE user_id = ?', [$days, $userId]);
    });
}

function starsLedgerBalance(string $code): int
{
    $a = DB::selectOne('SELECT a.type, coalesce(b.balance, 0) AS balance FROM ledger_accounts a
                         LEFT JOIN account_balances b ON b.ledger_account_id = a.id WHERE a.code = ?', [$code]);

    return $a ? Account::naturalFor($a->type, (int) $a->balance) : 0;
}

it('scenario 14: an eligible purchase earns Stars by the approved rule, only once it completes', function () {
    [$a, $b] = starAdmins();
    // No rule yet: nothing is earned (economics are the owner's decision).
    $shop = makeShop(price: 45000);
    [$u, $t] = makeCustomer();
    [, $first] = starsPickupOrder($shop, $t);
    starsCompleteDue();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 0);

    // 1 Star per 100 AFN of goods (minimum 200 AFN), plus 25 on the first completed order.
    starRule($a, $b, ['trigger' => 'purchase_amount', 'per_amount' => 10000, 'stars_per_amount' => 1, 'min_amount' => 20000]);
    starRule($a, $b, ['trigger' => 'first_order', 'stars_fixed' => 25]);
    [, $t2] = makeCustomer();
    [, $vo] = starsPickupOrder($shop, $t2, 2); // 900 AFN of goods
    dispatchOutbox();
    $this->getJson('/api/v1/me/stars', bearer($t2))->assertOk()->assertJsonPath('data.available', 0); // not completed yet
    starsCompleteDue();

    $this->getJson('/api/v1/me/stars', bearer($t2))->assertOk()
        ->assertJsonPath('data.available', 9 + 25)->assertJsonPath('data.total_earned', 34)->assertJsonPath('data.pending', 0);
    $this->getJson('/api/v1/me/stars/transactions', bearer($t2))->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('data.0.type', 'earn')
        ->assertJsonPath('data.1.source', ['type' => 'vendor_order', 'uuid' => $vo]);
    // The first customer's order completed before the rules: no retroactive Stars.
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 0);

    // A second order is not a first order; below the minimum earns nothing.
    starsPickupOrder($shop, $t2, 1); // 450 AFN → 4
    starsCompleteDue();
    $this->getJson('/api/v1/me/stars', bearer($t2))->assertOk()->assertJsonPath('data.available', 38);
    $cheap = makeShop(price: 15000);
    starsPickupOrder($cheap, $t2, 1);
    starsCompleteDue();
    $this->getJson('/api/v1/me/stars', bearer($t2))->assertOk()->assertJsonPath('data.available', 38);
})->group('scenario-14');

it('holds Stars as pending for the rule\'s days, then releases them; expired lots are removed', function () {
    [$a, $b] = starAdmins();
    starRule($a, $b, ['trigger' => 'purchase_amount', 'per_amount' => 10000, 'stars_per_amount' => 2, 'pending_days' => 3, 'expiry_days' => 30]);
    $shop = makeShop(price: 50000);
    [$u, $t] = makeCustomer();
    starsPickupOrder($shop, $t);
    starsCompleteDue();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.pending', 10)->assertJsonPath('data.available', 0);

    $this->artisan('stars:release-pending')->assertSuccessful();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.pending', 10); // too early

    starsAge($u->id, 4);
    $this->artisan('stars:release-pending')->assertSuccessful();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()
        ->assertJsonPath('data.pending', 0)->assertJsonPath('data.available', 10)->assertJsonPath('data.expiring_soon.stars', 10);

    starsAge($u->id, 31);
    $this->artisan('stars:expire')->assertSuccessful();
    $this->artisan('stars:expire')->assertSuccessful(); // a second run changes nothing
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()
        ->assertJsonPath('data.available', 0)->assertJsonPath('data.total_expired', 10)->assertJsonPath('data.expiring_soon', null);
    expect(DB::table('star_transactions')->where('user_id', $u->id)->where('type', 'expire')->sum('stars'))->toBe(-10);
});

it('scenario 15: admins award and deduct Stars with a second approver; everything is audited', function () {
    [$a, $b] = starAdmins('admin_finance');
    [$u, $t] = makeCustomer();
    $adj = $this->postJson('/api/v1/admin/stars/adjustments', ['customer' => $u->uuid, 'direction' => 'award', 'stars' => 120,
        'reason' => 'Goodwill for a late delivery'], $a)->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.uuid');
    recordFixture('admin-stars-adjustments', $this->getJson('/api/v1/admin/stars/adjustments', $a)->assertOk()->assertJsonPath('data.0.uuid', $adj));
    $this->postJson("/api/v1/admin/stars/adjustments/$adj/approve", [], $a)->assertStatus(409)->assertJsonPath('code', 'SECOND_APPROVER_REQUIRED');
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 0);
    $this->postJson("/api/v1/admin/stars/adjustments/$adj/approve", [], $b)->assertOk()->assertJsonPath('data.status', 'approved');
    $this->postJson("/api/v1/admin/stars/adjustments/$adj/approve", [], $b)->assertStatus(409)->assertJsonPath('code', 'STARS_STATUS_CONFLICT');

    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 120)->assertJsonPath('data.expiring_soon', null);
    $this->getJson('/api/v1/me/stars/transactions', bearer($t))->assertOk()
        ->assertJsonPath('data.0.type', 'admin_award')->assertJsonPath('data.0.note', 'Goodwill for a late delivery');

    // A deduction larger than the balance is refused at approval.
    $big = $this->postJson('/api/v1/admin/stars/adjustments', ['customer' => $u->uuid, 'direction' => 'deduct', 'stars' => 500,
        'reason' => 'Correction of a double award'], $a)->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/stars/adjustments/$big/approve", [], $b)->assertStatus(409)->assertJsonPath('code', 'STARS_INSUFFICIENT');
    $this->postJson("/api/v1/admin/stars/adjustments/$big/reject", ['note' => 'Wrong amount'], $a)->assertOk()->assertJsonPath('data.status', 'rejected');
    $ded = $this->postJson('/api/v1/admin/stars/adjustments', ['customer' => $u->uuid, 'direction' => 'deduct', 'stars' => 20,
        'reason' => 'Correction of a double award'], $a)->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/stars/adjustments/$ded/approve", [], $b)->assertOk();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 100);

    recordFixture('admin-stars-wallet', $this->getJson("/api/v1/admin/stars/wallets/{$u->uuid}", $a)->assertOk()
        ->assertJsonPath('data.wallet.available', 100)->assertJsonCount(2, 'data.transactions'));
    expect(DB::table('audit_logs')->pluck('action')->all())->toContain(
        'stars.adjustment_requested', 'stars.adjustment_approved', 'stars.adjustment_rejected');

    // Who may: customers and admins without stars.manage may not.
    $this->getJson('/api/v1/admin/stars/rules', bearer($t))->assertForbidden();
    $this->getJson('/api/v1/admin/stars/rules', bearer(adminToken('admin_support')))->assertForbidden();
    $this->getJson('/api/v1/admin/stars/rules', bearer(adminToken('admin_moderator')))->assertForbidden();
})->group('scenario-15');

it('scenario 16: duplicate events and replays add no Stars', function () {
    [$a, $b] = starAdmins();
    starRule($a, $b, ['trigger' => 'purchase_amount', 'per_amount' => 10000, 'stars_per_amount' => 1]);
    starRule($a, $b, ['trigger' => 'first_order', 'stars_fixed' => 25]);
    $shop = makeShop(price: 30000);
    [$u, $t] = makeCustomer();
    [, $vo] = starsPickupOrder($shop, $t);
    starsCompleteDue();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 28);

    // The same completion event delivered again (at-least-once outbox) and handled directly.
    $event = DB::table('outbox_events')->where('event', 'orders.vendor_order_completed')->where('aggregate_id', $vo)->first();
    DB::table('processed_events')->delete();
    DB::table('outbox_events')->where('id', $event->id)->update(['dispatched_at' => null]);
    app(OutboxDispatcher::class)->dispatchPending(100);
    app(StarEarner::class)->purchaseCompleted(json_decode($event->payload, true));
    app(StarEarner::class)->purchaseCompleted(json_decode($event->payload, true));

    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 28)->assertJsonPath('data.total_earned', 28);
    expect(DB::table('star_transactions')->where('user_id', $u->id)->count())->toBe(2);

    // The database refuses a second row with the same key, and history cannot be edited.
    $tx = DB::table('star_transactions')->where('user_id', $u->id)->first();
    expect(fn () => DB::transaction(fn () => DB::table('star_transactions')->insert([
        'uuid' => (string) Str::uuid7(), 'user_id' => $u->id, 'type' => 'earn', 'stars' => 3, 'status' => 'available',
        'idempotency_key' => $tx->idempotency_key,
    ])))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('star_transactions')->where('id', $tx->id)->update(['stars' => 999])))
        ->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('star_transactions')->where('id', $tx->id)->delete()))
        ->toThrow(QueryException::class);
})->group('scenario-16');

it('awards registration Stars once per new customer', function () {
    [$a, $b] = starAdmins();
    starRule($a, $b, ['trigger' => 'registration', 'stars_fixed' => 10]);
    $u = User::factory()->withRole('customer')->create();
    $payload = ['user_uuid' => $u->uuid, 'locale' => 'ps-AF'];
    app(StarEarner::class)->registered($payload);
    app(StarEarner::class)->registered($payload);
    expect((int) DB::table('customer_star_wallets')->where('user_id', $u->id)->value('available'))->toBe(10);
});

it('scenario 17: a customer redeems a reward for a coupon and uses it at checkout; TolBazar pays the store', function () {
    [$a, $b] = starAdmins();
    [$fa, $fb] = starAdmins('admin_finance');
    $reward = starReward($a, $b, ['stock' => 5, 'min_order_amount' => 50000]);
    $shop = makeShop(price: 40000);
    [$u, $t] = makeCustomer();

    // The public catalogue shows active rewards only.
    $this->getJson('/api/v1/stars/rewards')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cost_stars', 50)->assertJsonPath('data.0.value.amount', 10000);
    $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t))
        ->assertStatus(400)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');
    $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem())
        ->assertStatus(409)->assertJsonPath('code', 'STARS_INSUFFICIENT');
    expect(DB::table('coupons')->count())->toBe(0);

    starAward($fa, $fb, $u, 70);
    $key = idem();
    $r = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + $key)->assertCreated()
        ->assertJsonPath('data.stars', 50)->assertJsonPath('data.coupon.status', 'issued')->json('data');
    $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + $key)->assertCreated()
        ->assertJsonPath('data.uuid', $r['uuid']); // a replay, not a second redemption
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 20)->assertJsonPath('data.total_redeemed', 50);
    expect(DB::table('star_reward_items')->where('uuid', $reward)->value('stock'))->toBe(4)
        ->and($r['coupon']['code'])->toMatch('/^TB-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/');
    $coupon = $r['coupon']['uuid'];
    $this->getJson('/api/v1/me/coupons?status=usable', bearer($t))->assertOk()->assertJsonPath('data.0.uuid', $coupon);

    // Another customer cannot use it.
    [, $other] = makeCustomer();
    addToCart($other, $shop['offer'], 1);
    $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($other))->assertOk()
        ->assertJsonPath('data.placeable', false)->assertJsonPath('data.coupon.issue', 'COUPON_NOT_FOUND');

    // Checkout: below the coupon's minimum it is not usable; with two items it is.
    addToCart($t, $shop['offer'], 1);
    $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()
        ->assertJsonPath('data.placeable', false)->assertJsonPath('data.coupon.issue', 'COUPON_MIN_ORDER')
        ->assertJsonPath('data.totals.stars_discount.amount', 0);
    addToCart($t, $shop['offer'], 2);
    $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()
        ->assertJsonPath('data.placeable', true)->assertJsonPath('data.totals.stars_discount.amount', 10000)
        ->assertJsonPath('data.totals.total.amount', 70000)->assertJsonPath('data.coupon.code', $r['coupon']['code']);
    [$orderUuid, $vo] = starsPickupOrder($shop, $t, 0, $coupon);
    $order = $this->getJson("/api/v1/orders/$orderUuid", bearer($t))->assertOk()->json('data');
    expect($order['totals']['stars_discount']['amount'] ?? $order['stars_discount']['amount'])->toBe(10000);
    $this->getJson('/api/v1/me/coupons', bearer($t))->assertOk()->assertJsonPath('data.0.status', 'used');

    // Used once only.
    addToCart($t, $shop['offer'], 1);
    $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()
        ->assertJsonPath('data.placeable', false)->assertJsonPath('data.coupon.issue', 'COUPON_USED');

    // Completion: the store is owed the full price; commission is on the full price.
    starsCompleteDue();
    $biz = $shop['business']->id;
    expect(starsLedgerBalance('expense:promotions:stars'))->toBe(10000)
        ->and(starsLedgerBalance("vendor:$biz:payable"))->toBe(10000)
        ->and(DB::table('journal_entries')->where('source_uuid', $vo)->where('entry_type', 'stars_discount')->count())->toBe(1)
        ->and((int) DB::selectOne('SELECT coalesce(sum(balance), 0) AS s FROM account_balances')->s)->toBe(0);
})->group('scenario-17');

it('applies a coupon across stores by goods share, never to delivery, and returns it when the order is cancelled', function () {
    [$a, $b] = starAdmins();
    $reward = starReward($a, $b, ['value_amount' => 10001]);
    $s1 = makeShop(price: 20000);
    $s2 = makeShop(price: 10000);
    [$u, $t] = makeCustomer();
    starAward($a, $b, $u, 50);
    $coupon = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem())->assertCreated()->json('data.coupon.uuid');

    addToCart($t, $s1['offer'], 1);
    addToCart($t, $s2['offer'], 1);
    $q = $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()->json('data');
    $shares = array_map(fn ($g) => $g['stars_discount']['amount'], $q['groups']);
    sort($shares);
    expect($shares)->toBe([3334, 6667])->and($q['totals']['total']['amount'])->toBe(30000 - 10001);

    $o = $this->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated()->json('data');
    $row = DB::table('orders')->where('uuid', $o['uuid'])->first();
    expect((int) $row->stars_discount_amount)->toBe(10001)->and((int) $row->stars_redeemed)->toBe(50)
        ->and((int) DB::table('vendor_orders')->where('order_id', $row->id)->sum('stars_discount_amount'))->toBe(10001);

    // One store cancels: the other store's order still uses the coupon.
    $cancel = fn ($vo) => $this->postJson("/api/v1/orders/{$o['uuid']}/vendor-orders/$vo/cancel", ['reason_code' => 'changed_mind'], bearer($t))->assertOk();
    $cancel($o['vendor_orders'][0]['uuid']);
    expect(DB::table('coupons')->where('uuid', $coupon)->value('status'))->toBe('used');
    // Every store order cancelled: the coupon is the customer's again (Stars are not refunded).
    $cancel($o['vendor_orders'][1]['uuid']);
    expect(DB::table('coupons')->where('uuid', $coupon)->value('status'))->toBe('issued');
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 0);
    addToCart($t, $s1['offer'], 1);
    $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()->assertJsonPath('data.placeable', true);
});

it('refuses a quote placed after its coupon was used elsewhere, and an expired coupon', function () {
    [$a, $b] = starAdmins();
    $reward = starReward($a, $b, ['valid_days' => 2]);
    $shop = makeShop(price: 40000);
    [$u, $t] = makeCustomer();
    starAward($a, $b, $u, 50);
    $coupon = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem())->assertCreated()->json('data.coupon.uuid');
    addToCart($t, $shop['offer'], 1);
    $q1 = $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()->json('data.quote_id');
    $q2 = $this->postJson('/api/v1/checkout/quote', ['coupon' => $coupon], bearer($t))->assertOk()->json('data.quote_id');
    $this->postJson('/api/v1/orders', ['quote_id' => $q1, 'payment_method' => 'cod'], bearer($t) + idem())->assertCreated();
    addToCart($t, $shop['offer'], 1);
    $this->postJson('/api/v1/orders', ['quote_id' => $q2, 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertStatus(409)->assertJsonPath('code', 'QUOTE_NOT_PLACEABLE')->assertJsonPath('issues', ['COUPON_USED']);

    starAward($a, $b, $u, 50);
    $c2 = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem())->assertCreated()->json('data.coupon.uuid');
    starsAge($u->id, 3);
    $this->postJson('/api/v1/checkout/quote', ['coupon' => $c2], bearer($t))->assertOk()->assertJsonPath('data.coupon.issue', 'COUPON_EXPIRED');
    $this->artisan('stars:expire')->assertSuccessful();
    expect(DB::table('coupons')->where('uuid', $c2)->value('status'))->toBe('expired');
});

it('freezes a wallet: earnings wait as pending and redemptions are refused', function () {
    [$a, $b] = starAdmins();
    starRule($a, $b, ['trigger' => 'purchase_amount', 'per_amount' => 10000, 'stars_per_amount' => 1]);
    $reward = starReward($a, $b, ['cost_stars' => 1]);
    $shop = makeShop(price: 50000);
    [$u, $t] = makeCustomer();
    starAward($a, $b, $u, 5);
    $this->postJson("/api/v1/admin/stars/wallets/{$u->uuid}/freeze", ['reason' => 'Suspected abuse'], $a)->assertOk();
    $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem())
        ->assertStatus(409)->assertJsonPath('code', 'STARS_WALLET_FROZEN');
    starsPickupOrder($shop, $t);
    starsCompleteDue();
    $this->artisan('stars:release-pending')->assertSuccessful();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()
        ->assertJsonPath('data.frozen', true)->assertJsonPath('data.pending', 5)->assertJsonPath('data.available', 5);

    $this->postJson("/api/v1/admin/stars/wallets/{$u->uuid}/unfreeze", [], $a)->assertOk();
    $this->artisan('stars:release-pending')->assertSuccessful();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.pending', 0)->assertJsonPath('data.available', 10);
    $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem())->assertCreated();
});

it('reconciles cached wallets against the ledger and reports differences', function () {
    [$a, $b] = starAdmins();
    [$u] = makeCustomer();
    starAward($a, $b, $u, 40);
    $this->artisan('stars:reconcile')->assertSuccessful();
    $this->getJson('/api/v1/admin/stars/reconciliation', $a)->assertOk()->assertJsonCount(0, 'data');

    DB::table('customer_star_wallets')->where('user_id', $u->id)->update(['available' => 41]); // TEST ONLY: drift
    $this->artisan('stars:reconcile')->assertSuccessful();
    $res = $this->getJson('/api/v1/admin/stars/reconciliation', $a)->assertOk();
    recordFixture('admin-stars-reconciliation', $res);
    $issues = collect($res->json('data'))->keyBy('kind');
    expect($issues['available'])->toMatchArray(['customer' => $u->uuid, 'expected' => 40, 'actual' => 41])
        ->and($issues['lots'])->toMatchArray(['expected' => 41, 'actual' => 40]);
});

it('keeps rules, campaigns and rewards to approved proposals by a second admin', function () {
    [$a, $b] = starAdmins();
    $rule = $this->postJson('/api/v1/admin/stars/rules', ['trigger' => 'purchase_amount', 'per_amount' => 10000, 'stars_per_amount' => 1,
        'note' => 'Pilot rule'], $a)->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/stars/rules/$rule/approve", [], $a)->assertStatus(409)->assertJsonPath('code', 'SECOND_APPROVER_REQUIRED');
    // Only built triggers; a fixed-amount trigger cannot take purchase settings.
    $this->postJson('/api/v1/admin/stars/rules', ['trigger' => 'review', 'stars_fixed' => 5, 'note' => 'Not built'], $a)->assertUnprocessable();
    $this->postJson('/api/v1/admin/stars/rules', ['trigger' => 'first_order', 'stars_fixed' => 5, 'per_amount' => 100, 'note' => 'Mixed'], $a)->assertUnprocessable();
    $this->postJson("/api/v1/admin/stars/rules/$rule/approve", [], $b)->assertOk();

    $campaign = $this->postJson('/api/v1/admin/stars/campaigns', ['name' => ['en' => 'Eid double Stars'], 'rules' => [$rule],
        'multiplier_bps' => 20000, 'starts_at' => now()->subMinute()->toIso8601String(), 'ends_at' => now()->addDays(3)->toIso8601String(),
        'budget_stars' => 15], $a)->assertCreated()->json('data.uuid');
    recordFixture('admin-stars-campaigns', $this->getJson('/api/v1/admin/stars/campaigns', $a)->assertOk()->assertJsonPath('data.0.uuid', $campaign));
    recordFixture('admin-stars-rules', $this->getJson('/api/v1/admin/stars/rules', $a)->assertOk());
    $this->postJson("/api/v1/admin/stars/campaigns/$campaign/approve", [], $a)->assertStatus(409);
    $this->postJson("/api/v1/admin/stars/campaigns/$campaign/approve", [], $b)->assertOk();

    $reward = $this->postJson('/api/v1/admin/stars/rewards', ['name' => ['en' => 'Pending reward'], 'cost_stars' => 1,
        'value_amount' => 1000, 'valid_days' => 7], $a)->assertCreated()->json('data.uuid');
    $this->getJson('/api/v1/stars/rewards')->assertOk()->assertJsonCount(0, 'data'); // not approved yet
    recordFixture('admin-stars-rewards', $this->getJson('/api/v1/admin/stars/rewards', $a)->assertOk());
    $this->postJson("/api/v1/admin/stars/rewards/$reward/reject", ['reason' => 'Value too high'], $b)->assertOk();

    // The campaign doubles purchase Stars until its budget is spent.
    $shop = makeShop(price: 100000);
    [, $t] = makeCustomer();
    starsPickupOrder($shop, $t); // 10 + 10 bonus
    starsPickupOrder($shop, $t); // 10 + 5 (budget left)
    starsCompleteDue();
    $this->getJson('/api/v1/me/stars', bearer($t))->assertOk()->assertJsonPath('data.available', 35);
    expect((int) DB::table('star_campaigns')->where('uuid', $campaign)->value('spent_stars'))->toBe(15);
});

it('records the customer Stars responses for the web and app contracts', function () {
    [$a, $b] = starAdmins();
    $en = ['Accept-Language' => 'en'];
    starRule($a, $b, ['trigger' => 'purchase_amount', 'per_amount' => 10000, 'stars_per_amount' => 1, 'expiry_days' => 365]);
    starRule($a, $b, ['trigger' => 'first_order', 'stars_fixed' => 25, 'expiry_days' => 365]);
    $reward = starReward($a, $b, ['name' => ['ps' => 'د ۱۰۰ افغانیو کوپون', 'en' => '100 AFN off your order'],
        'description' => ['en' => 'Use it on any order of 500 AFN or more.'], 'min_order_amount' => 50000, 'sort' => 1]);
    starReward($a, $b, ['name' => ['en' => '500 AFN off your order'], 'cost_stars' => 400, 'value_amount' => 50000, 'sort' => 2]);
    starReward($a, $b, ['name' => ['en' => 'Free delivery voucher'], 'cost_stars' => 30, 'value_amount' => 5000, 'stock' => 0, 'sort' => 3]);
    $shop = makeShop(price: 60000);
    [$u, $t] = makeCustomer();
    starAward($a, $b, $u, 150);
    $first = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem() + $en)->assertCreated();
    $second = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => $reward], bearer($t) + idem() + $en)->assertCreated();
    $problem = $this->postJson('/api/v1/me/stars/redemptions', ['reward' => DB::table('star_reward_items')->where('cost_stars', 400)->value('uuid')],
        bearer($t) + idem() + $en)->assertStatus(409)->assertJsonPath('code', 'STARS_INSUFFICIENT');

    // The first coupon pays part of a first order: 600 − 100 AFN paid → 5 Stars, plus 25 for the first order.
    addToCart($t, $shop['offer'], 1);
    $quote = $this->postJson('/api/v1/checkout/quote', ['coupon' => $first->json('data.coupon.uuid')], bearer($t) + $en)->assertOk()
        ->assertJsonPath('data.placeable', true)->assertJsonPath('data.totals.stars_discount.amount', 10000);
    starsPickupOrder($shop, $t, 0, $first->json('data.coupon.uuid'));
    starsCompleteDue();
    DB::update("UPDATE star_lots SET expires_at = clock_timestamp() + interval '12 days' WHERE user_id = ? AND expires_at IS NOT NULL", [$u->id]);

    $wallet = $this->getJson('/api/v1/me/stars', bearer($t) + $en)->assertOk()
        ->assertJsonPath('data.available', 80)->assertJsonPath('data.expiring_soon.stars', 30);
    $history = $this->getJson('/api/v1/me/stars/transactions', bearer($t) + $en)->assertOk()->assertJsonCount(5, 'data');
    $rewards = $this->getJson('/api/v1/stars/rewards', $en)->assertOk()->assertJsonCount(3, 'data');
    $coupons = $this->getJson('/api/v1/me/coupons', bearer($t) + $en)->assertOk()->assertJsonCount(2, 'data');

    recordFixture('stars-wallet', $wallet);
    recordFixture('star-transactions', $history);
    recordFixture('star-rewards', $rewards);
    recordFixture('star-redemption', $second);
    recordFixture('coupons', $coupons);
    recordFixture('quote-coupon', $quote);
    recordFixture('stars-problem', $problem);
});
