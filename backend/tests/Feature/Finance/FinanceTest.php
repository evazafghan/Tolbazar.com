<?php

use App\Modules\Delivery\Services\DeliveryCodes;
use App\Modules\Finance\Contracts\CommissionRates;
use App\Modules\Finance\Services\Account;
use App\Modules\Finance\Services\Postings;
use App\Modules\Identity\Models\User;
use App\Modules\Orders\Services\PickupCodes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Phase 9 (FINANCE_ENGINE.md): acceptance scenarios 20 (financial records stay balanced) and 21
 * (refunds and corrections are auditable), commission rules, four-eyes rules and vendor tenancy.
 */

/** Two different finance admins: [headers A, headers B]. */
function financeAdmins(): array
{
    return array_map(fn () => bearer(tokenFor(User::factory()->withRole('admin_finance')->create(), 'web_admin')), [1, 2]);
}

/** Proposes a commission rule as $a and has $b approve it; returns its uuid. */
function activeRule(array $a, array $b, array $body): string
{
    $uuid = test()->postJson('/api/v1/admin/finance/commission-rules', $body + ['note' => 'Pilot commission'], $a)
        ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.uuid');
    test()->postJson("/api/v1/admin/finance/commission-rules/$uuid/approve", [], $b)->assertOk()->assertJsonPath('data.status', 'active');

    return $uuid;
}

/** Natural balance of a ledger account by code (0 if unused). */
function bal(string $code): int
{
    $a = DB::selectOne('SELECT a.type, coalesce(b.balance, 0) AS balance FROM ledger_accounts a
                         LEFT JOIN account_balances b ON b.ledger_account_id = a.id WHERE a.code = ?', [$code]);

    return $a ? Account::naturalFor($a->type, (int) $a->balance) : 0;
}

function trialBalance(): int
{
    return (int) DB::selectOne('SELECT coalesce(sum(balance), 0) AS s FROM account_balances')->s;
}

/** A TolBazar driver delivers a ready platform-delivery order; returns [shop, customer token, order, vo, job, driver]. */
function deliveredPlatformOrder(): array
{
    [, $dt, $driver] = onlineDriver();
    [$shop, $t, $order, $vo, $job] = readyDeliveryOrder();
    takeOffer($dt);
    test()->postJson("/api/v1/driver/jobs/{$job->uuid}/picked-up", [], bearer($dt))->assertOk();
    test()->postJson("/api/v1/driver/jobs/{$job->uuid}/deliver", ['code' => DeliveryCodes::for($vo['uuid'])], bearer($dt))->assertOk();
    dispatchOutbox();

    return [$shop, $t, $order, $vo, DB::table('delivery_jobs')->where('id', $job->id)->first(), $driver, $dt];
}

/** A customer-pickup order of $shop, handed over; returns the vendor order uuid. */
function pickedUpOrder(array $shop, int $qty = 1): string
{
    [, $t] = makeCustomer();
    addToCart($t, $shop['offer'], $qty);
    $q = test()->postJson('/api/v1/checkout/quote', [], bearer($t))->assertOk()->json('data');
    $vo = test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data.vendor_orders.0.uuid');
    $base = "/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/$vo";
    test()->postJson("$base/accept", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/ready-for-pickup", [], bearer($shop['token']))->assertOk();
    test()->postJson("$base/pickup-confirm", ['code' => PickupCodes::for($vo)], bearer($shop['token']))->assertOk();

    return $vo;
}

function completeDue(): void
{
    test()->travel((int) config('tolbazar.orders.return_window_hours') + 1)->hours();
    test()->artisan('orders:complete-due')->assertSuccessful();
    dispatchOutbox();
    test()->travelBack(); // admin sessions are short-lived; the rest of the test acts "now"
}

it('scenario 20: a TolBazar-delivered cash order posts balanced entries from delivery to every payout', function () {
    [$a, $b] = financeAdmins();
    // Four-eyes on rules: the proposer cannot approve their own rule.
    $rule = $this->postJson('/api/v1/admin/finance/commission-rules', ['scope' => 'global', 'rate_bps' => 1000, 'note' => 'Pilot 10%'], $a)
        ->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/finance/commission-rules/$rule/approve", [], $a)->assertStatus(409)->assertJsonPath('code', 'SECOND_APPROVER_REQUIRED');
    $this->postJson("/api/v1/admin/finance/commission-rules/$rule/approve", [], $b)->assertOk()->assertJsonPath('data.status', 'active');

    [$shop, , , $vo, $job, $driver, $dt] = deliveredPlatformOrder();
    $T = (int) $job->cod_amount;
    $F = (int) $job->fee_amount;
    $E = (int) $job->driver_earning_amount;
    $D = (int) $job->platform_commission_amount;
    $B = $T - $F;
    $C = intdiv($B * 1000, 10000);
    $biz = $shop['business']->id;
    expect(DB::table('order_items')->join('vendor_orders', 'vendor_orders.id', '=', 'order_items.vendor_order_id')
        ->where('vendor_orders.uuid', $vo['uuid'])->value('commission_bps'))->toBe(1000);

    // Delivery: the driver holds the cash; the goods wait in orders_in_progress.
    $entry = DB::table('journal_entries')->where('entry_type', 'delivery_cash')->where('source_uuid', $job->uuid)->first();
    expect($entry)->not->toBeNull()
        ->and(bal("driver:{$driver->id}:cod_held"))->toBe($T)
        ->and(bal("driver:{$driver->id}:payable"))->toBe($E)
        ->and(bal('platform:orders_in_progress'))->toBe($B)
        ->and(bal('revenue:commission:delivery'))->toBe($D)
        ->and(trialBalance())->toBe(0);
    $this->getJson('/api/v1/driver/earnings', bearer($dt))->assertOk()
        ->assertJsonPath('meta.balance.owed.amount', $E)->assertJsonPath('meta.balance.cash_held.amount', $T);

    // A replayed delivery event never posts twice.
    app(Postings::class)->deliveryCash(['courier' => 'platform', 'driver_id' => $driver->id, 'job_uuid' => $job->uuid,
        'vendor_order_uuid' => $vo['uuid'], 'cod' => $T, 'fee' => $F, 'driver_earning' => $E, 'commission' => $D, 'currency' => 'AFN']);
    expect(DB::table('journal_entries')->where('source_uuid', $job->uuid)->count())->toBe(1);

    // Cash hand-in: never more than the driver holds.
    $driverUuid = $driver->uuid;
    $this->postJson('/api/v1/admin/finance/cod-remittances', ['driver_uuid' => $driverUuid, 'amount' => $T + 1], $a + idem())
        ->assertStatus(422)->assertJsonPath('code', 'AMOUNT_EXCEEDS_BALANCE')->assertJsonPath('available', $T);
    $this->postJson('/api/v1/admin/finance/cod-remittances', ['driver_uuid' => $driverUuid, 'amount' => $T], $a)
        ->assertStatus(400)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');
    $this->postJson('/api/v1/admin/finance/cod-remittances', ['driver_uuid' => $driverUuid, 'amount' => $T, 'note' => 'Evening hand-in'], $a + idem())
        ->assertCreated()->assertJsonPath('data.amount.amount', $T)->assertJsonPath('data.driver.uuid', $driverUuid);
    expect(bal('platform:cash'))->toBe($T)->and(bal("driver:{$driver->id}:cod_held"))->toBe(0);

    // The return window closes: the sale settles to the store, less commission.
    completeDue();
    expect(bal('platform:orders_in_progress'))->toBe(0)
        ->and(bal("vendor:$biz:payable"))->toBe($B - $C)
        ->and(bal('revenue:commission:product'))->toBe($C)
        ->and(DB::table('commission_transactions')->where('source_uuid', $vo['uuid'])->where('stream', 'product')->value('amount'))->toBe($C);

    // Driver payout: created by one admin, paid by another.
    $this->postJson('/api/v1/admin/finance/driver-payouts', ['driver_uuid' => $driverUuid, 'amount' => $E + 1, 'method' => 'cash'], $a + idem())
        ->assertStatus(422)->assertJsonPath('code', 'AMOUNT_EXCEEDS_BALANCE');
    $dp = $this->postJson('/api/v1/admin/finance/driver-payouts', ['driver_uuid' => $driverUuid, 'amount' => $E, 'method' => 'cash'], $a + idem())
        ->assertCreated()->assertJsonPath('data.status', 'requested')->json('data.uuid');
    recordFixture('admin-driver-payouts', $this->getJson('/api/v1/admin/finance/driver-payouts?status=requested', $a)->assertOk()->assertJsonPath('data.0.uuid', $dp));
    $this->postJson("/api/v1/admin/finance/driver-payouts/$dp/pay", [], $a + idem())->assertStatus(409)->assertJsonPath('code', 'SECOND_APPROVER_REQUIRED');
    $this->postJson("/api/v1/admin/finance/driver-payouts/$dp/pay", ['reference' => 'Cash desk 1'], $b + idem())->assertOk()->assertJsonPath('data.status', 'paid');
    $this->postJson("/api/v1/admin/finance/driver-payouts/$dp/pay", [], $b + idem())->assertStatus(409)->assertJsonPath('code', 'PAYOUT_NOT_PENDING');
    expect(bal("driver:{$driver->id}:payable"))->toBe(0);

    // Vendor payout: the owner asks, finance approves, a different admin pays.
    $vf = "/api/v1/vendor/businesses/{$shop['business']->uuid}/finance";
    $this->getJson("$vf/statement", bearer($shop['token']))->assertOk()
        ->assertJsonPath('data.payable.amount', $B - $C)->assertJsonPath('data.available_for_payout.amount', $B - $C)
        ->assertJsonPath('data.totals.commission.amount', $C)->assertJsonPath('data.sales.0.vendor_order_uuid', $vo['uuid']);
    $this->postJson("$vf/payouts", ['amount' => $B - $C + 1], bearer($shop['token']) + idem())->assertStatus(422)->assertJsonPath('code', 'AMOUNT_EXCEEDS_BALANCE');
    $vp = $this->postJson("$vf/payouts", ['amount' => $B - $C], bearer($shop['token']) + idem())->assertCreated()->json('data.uuid');
    $this->getJson("$vf/statement", bearer($shop['token']))->assertJsonPath('data.available_for_payout.amount', 0);
    recordFixture('admin-vendor-payouts', $this->getJson('/api/v1/admin/finance/vendor-payouts?status=requested', $a)->assertOk()->assertJsonPath('data.0.uuid', $vp));
    $this->postJson("/api/v1/admin/finance/vendor-payouts/$vp/approve", [], $a + idem())->assertOk()->assertJsonPath('data.status', 'approved')
        ->assertJsonPath('data.business.uuid', $shop['business']->uuid);
    $this->postJson("/api/v1/admin/finance/vendor-payouts/$vp/pay", [], $a + idem())->assertStatus(409)->assertJsonPath('code', 'SECOND_APPROVER_REQUIRED');
    $this->postJson("/api/v1/admin/finance/vendor-payouts/$vp/pay", ['reference' => 'HesabPay 778'], $b + idem())->assertOk()->assertJsonPath('data.status', 'paid');

    // What is left in the till is exactly TolBazar's revenue; the books balance.
    expect(bal('platform:cash'))->toBe($C + $D)->and(bal("vendor:$biz:payable"))->toBe(0)->and(trialBalance())->toBe(0);
    $journal = $this->getJson('/api/v1/admin/finance/journal', $a)->assertOk()->json('data');
    expect(array_column($journal, 'type'))->toBe(['vendor_payout', 'driver_payout', 'order_settlement', 'cod_remittance', 'delivery_cash']);
    foreach ($journal as $e) {
        expect(array_sum(array_map(fn ($l) => $l['debit']['amount'] ?? 0, $e['lines'])))
            ->toBe(array_sum(array_map(fn ($l) => $l['credit']['amount'] ?? 0, $e['lines'])));
    }

    // Nightly reconciliation of the delivery day matches.
    $day = DB::selectOne("SELECT (delivered_at AT TIME ZONE 'Asia/Kabul')::date::text AS d FROM delivery_jobs WHERE id = ?", [$job->id])->d;
    $this->artisan('finance:reconcile', ['--date' => $day])->assertSuccessful();
    expect(DB::table('financial_reconciliations')->where('period', $day)->pluck('status', 'type')->all())
        ->toBe(['ledger' => 'matched', 'cod_driver' => 'matched']);

    // The database itself refuses a posted line being changed or deleted …
    expect(fn () => DB::transaction(fn () => DB::table('journal_lines')->where('journal_entry_id', $entry->id)->update(['debit_amount' => 1])))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('journal_entries')->where('id', $entry->id)->delete()))->toThrow(QueryException::class);
    // … and an unbalanced entry at commit.
    expect(fn () => DB::transaction(function () {
        $id = DB::table('journal_entries')->insertGetId(['uuid' => (string) Str::uuid7(), 'entry_type' => 'cod_remittance', 'source_type' => 'cod_remittance',
            'source_uuid' => (string) Str::uuid7(), 'idempotency_key' => 'test:'.Str::random(8), 'currency' => 'AFN']);
        $account = DB::table('ledger_accounts')->where('code', 'platform:cash')->value('id');
        DB::table('journal_lines')->insert(['journal_entry_id' => $id, 'ledger_account_id' => $account, 'debit_amount' => 100, 'credit_amount' => 0]);
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    }))->toThrow(QueryException::class, 'unbalanced');
})->group('scenario-20');

it('records a cash mismatch for finance staff to resolve', function () {
    [$a] = financeAdmins();
    [, , , , $job] = deliveredPlatformOrder();
    // A correction that wrongly reverses the delivery's cash posting leaves the day's driver cash unmatched.
    $entry = DB::table('journal_entries')->where('source_uuid', $job->uuid)->value('uuid');
    $this->postJson("/api/v1/admin/finance/journal/$entry/reverse", ['reason' => 'Posted to the wrong driver'], $a + idem())->assertCreated();
    $day = DB::selectOne("SELECT (delivered_at AT TIME ZONE 'Asia/Kabul')::date::text AS d FROM delivery_jobs WHERE id = ?", [$job->id])->d;

    $this->artisan('finance:reconcile', ['--date' => $day])->assertFailed();
    $res = $this->getJson('/api/v1/admin/finance/reconciliations?status=open', $a)->assertOk();
    recordFixture('admin-reconciliations', $res);
    $rec = collect($res->json('data'))->firstWhere('type', 'cod_driver');
    expect($rec['difference']['amount'])->toBe(-(int) $job->cod_amount)->and($rec['details']['mismatches'][0]['job_uuid'])->toBe($job->uuid);
    $this->postJson("/api/v1/admin/finance/reconciliations/{$rec['uuid']}/resolve", ['notes' => 'Re-posted manually after review'], $a)
        ->assertOk()->assertJsonPath('data.status', 'resolved');
    $this->postJson("/api/v1/admin/finance/reconciliations/{$rec['uuid']}/resolve", ['notes' => 'Again'], $a)
        ->assertStatus(409)->assertJsonPath('code', 'RECONCILIATION_NOT_OPEN');
    $this->artisan('finance:reconcile', ['--date' => $day])->assertFailed(); // a rerun never reopens a resolved day
    expect(DB::table('financial_reconciliations')->where('uuid', $rec['uuid'])->value('status'))->toBe('resolved');
});

it('scenario 21: a returned TolBazar delivery is refunded with two approvals, and corrections are reversals', function () {
    config(['tolbazar.finance.refund_second_approval_over' => 1000]);
    [$a, $b] = financeAdmins();
    [$shop, $t, $order, $vo, $job, $driver] = deliveredPlatformOrder();
    $T = (int) $job->cod_amount;
    $F = (int) $job->fee_amount;
    $customerId = DB::table('orders')->where('uuid', $order['uuid'])->value('user_id');

    $this->postJson("/api/v1/orders/{$order['uuid']}/vendor-orders/{$vo['uuid']}/return", ['reason' => 'Wrong size delivered'], bearer($t))->assertOk();
    $this->postJson("/api/v1/vendor/businesses/{$shop['business']->uuid}/orders/{$vo['uuid']}/accept-return", ['restock' => true], bearer($shop['token']))->assertOk();
    $res = $this->getJson('/api/v1/admin/refunds?status=requested', $a)->assertOk();
    recordFixture('admin-refunds', $res);
    $refund = $res->json('data.0');
    expect($refund['amount']['amount'])->toBe($T)->and($refund['vendor_order']['uuid'])->toBe($vo['uuid']);

    $this->postJson("/api/v1/admin/refunds/{$refund['uuid']}/approve", [], $a + idem())->assertOk()
        ->assertJsonPath('data.status', 'requested')->assertJsonPath('data.awaiting_second_approval', true);
    $this->postJson("/api/v1/admin/refunds/{$refund['uuid']}/approve", [], $a + idem())->assertStatus(409)->assertJsonPath('code', 'SECOND_APPROVER_REQUIRED');
    $this->postJson("/api/v1/admin/refunds/{$refund['uuid']}/approve", [], $b + idem())->assertOk()->assertJsonPath('data.status', 'approved');
    $this->postJson("/api/v1/admin/refunds/{$refund['uuid']}/approve", [], $b + idem())->assertStatus(409)->assertJsonPath('code', 'REFUND_NOT_PENDING');
    dispatchOutbox();
    expect(bal("customer:$customerId:refund_payable"))->toBe($T)
        ->and(bal('platform:orders_in_progress'))->toBe(0)
        ->and(bal('expense:refunded_delivery_fees'))->toBe($F);

    // The driver hands the cash in, the customer gets it back.
    $this->postJson('/api/v1/admin/finance/cod-remittances', ['driver_uuid' => $driver->uuid, 'amount' => $T], $a + idem())->assertCreated();
    $this->postJson("/api/v1/admin/refunds/{$refund['uuid']}/pay", ['reference' => 'Counter receipt 12'], $b + idem())->assertOk()
        ->assertJsonPath('data.status', 'completed')->assertJsonPath('data.payment_reference', 'Counter receipt 12');
    dispatchOutbox();
    expect(bal("customer:$customerId:refund_payable"))->toBe(0)->and(bal('platform:cash'))->toBe(0)->and(trialBalance())->toBe(0);

    // A returned order never completes, so no sales commission is ever charged.
    completeDue();
    expect(DB::table('commission_transactions')->where('source_uuid', $vo['uuid'])->where('stream', 'product')->exists())->toBeFalse();

    // A correction is a reversal entry: once only, and a reversal is never reversed.
    $remit = DB::table('journal_entries')->where('entry_type', 'cod_remittance')->value('uuid');
    $this->postJson("/api/v1/admin/finance/journal/$remit/reverse", ['reason' => 'x'], $a + idem())->assertStatus(422);
    $rev = $this->postJson("/api/v1/admin/finance/journal/$remit/reverse", ['reason' => 'Counted twice by mistake'], $a + idem())
        ->assertCreated()->assertJsonPath('data.type', 'reversal')->assertJsonPath('data.reverses', $remit)->json('data');
    expect(bal('platform:cash'))->toBe(-$T)->and(bal("driver:{$driver->id}:cod_held"))->toBe($T);
    $this->postJson("/api/v1/admin/finance/journal/$remit/reverse", ['reason' => 'Counted twice by mistake'], $a + idem())
        ->assertStatus(409)->assertJsonPath('code', 'ENTRY_ALREADY_REVERSED');
    $this->postJson("/api/v1/admin/finance/journal/{$rev['uuid']}/reverse", ['reason' => 'Undo the undo'], $a + idem())
        ->assertStatus(409)->assertJsonPath('code', 'ENTRY_IS_REVERSAL');
    $this->getJson("/api/v1/admin/finance/journal/$remit", $a)->assertOk()->assertJsonPath('data.reversed_by', $rev['uuid']);
    recordFixture('admin-journal', $this->getJson('/api/v1/admin/finance/journal', $a)->assertOk());
    recordFixture('admin-cod-remittances', $this->getJson('/api/v1/admin/finance/cod-remittances', $a)->assertOk()->assertJsonCount(1, 'data'));

    // Every decision left an audit record.
    expect(DB::table('audit_logs')->pluck('action')->all())->toContain(
        'orders.refund_first_approval', 'orders.refund_approved', 'orders.refund_paid', 'finance.cod_remitted', 'finance.entry_reversed');
})->group('scenario-21');

it('charges commission to a store that took the cash itself and nets it from its payout', function () {
    [$a, $b] = financeAdmins();
    $shop = makeShop(price: 40000);
    activeRule($a, $b, ['scope' => 'global', 'rate_bps' => 1000]);
    activeRule($a, $b, ['scope' => 'business', 'scope_uuid' => $shop['business']->uuid, 'rate_bps' => 500]); // business beats global
    $vo = pickedUpOrder($shop);
    completeDue();
    $biz = $shop['business']->id;
    expect(bal("vendor:$biz:receivable"))->toBe(2000)
        ->and(DB::table('journal_entries')->where('source_uuid', $vo)->value('entry_type'))->toBe('vendor_commission');

    // TEST ONLY: a settled TolBazar-delivered sale of 100 000 (10 000 commission) for the same store.
    app(Postings::class)->settlement(['vendor_order_uuid' => (string) Str::uuid7(), 'business_id' => $biz, 'fulfillment_method' => 'platform_delivery',
        'total' => 100000, 'delivery_fee' => 0, 'commission' => 10000, 'currency' => 'AFN']);
    $vf = "/api/v1/vendor/businesses/{$shop['business']->uuid}/finance";
    $this->getJson("$vf/statement", bearer($shop['token']))->assertOk()
        ->assertJsonPath('data.payable.amount', 90000)->assertJsonPath('data.commission_owed.amount', 2000)
        ->assertJsonPath('data.available_for_payout.amount', 88000);
    $vp = $this->postJson("$vf/payouts", ['amount' => 88000], bearer($shop['token']) + idem())->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/finance/vendor-payouts/$vp/approve", [], $a + idem())->assertOk();
    $this->postJson("/api/v1/admin/finance/vendor-payouts/$vp/pay", [], $b + idem())->assertOk()->assertJsonPath('data.netted.amount', 2000);
    expect(bal("vendor:$biz:payable"))->toBe(0)->and(bal("vendor:$biz:receivable"))->toBe(0)->and(trialBalance())->toBe(0);
    $this->getJson("$vf/payouts", bearer($shop['token']))->assertOk()->assertJsonPath('data.0.status', 'paid')->assertJsonMissingPath('data.0.business');
});

it('lists sales completed without a commission rule as gaps', function () {
    [$a] = financeAdmins();
    $shop = makeShop(price: 30000);
    $vo = pickedUpOrder($shop);
    completeDue();
    expect(DB::table('vendor_orders')->where('uuid', $vo)->value('commission_amount'))->toBe(0)
        ->and(DB::table('journal_entries')->where('source_uuid', $vo)->exists())->toBeFalse();
    $this->getJson('/api/v1/admin/finance/commission-gaps', $a)->assertOk()
        ->assertJsonPath('data.0.vendor_order_uuid', $vo)->assertJsonPath('data.0.base.amount', 30000)
        ->assertJsonPath('data.0.business.uuid', $shop['business']->uuid);
});

it('resolves commission: business, then nearest category, then global; only active rules; snapshot at placement', function () {
    [$a, $b] = financeAdmins();
    $h = bearer(adminToken('admin_ops'));
    $electronics = DB::table('categories')->where('slug', 'electronics')->value('uuid');
    $phones = $this->postJson('/api/v1/admin/categories', ['parent_uuid' => $electronics, 'slug' => 'phones', 'name' => ['en' => 'Phones']], $h)->assertCreated()->json('data.uuid');
    $this->postJson('/api/v1/admin/categories', ['parent_uuid' => $phones, 'slug' => 'android', 'name' => ['en' => 'Android']], $h)->assertCreated();

    $global = activeRule($a, $b, ['scope' => 'global', 'rate_bps' => 300]);
    activeRule($a, $b, ['scope' => 'category', 'scope_uuid' => $electronics, 'rate_bps' => 700]);
    activeRule($a, $b, ['scope' => 'category', 'scope_uuid' => $phones, 'rate_bps' => 800]);
    $phonesHigh = activeRule($a, $b, ['scope' => 'category', 'scope_uuid' => $phones, 'rate_bps' => 850, 'priority' => 5]);
    $this->postJson('/api/v1/admin/finance/commission-rules', ['scope' => 'category', 'scope_uuid' => DB::table('categories')->where('slug', 'android')->value('uuid'),
        'rate_bps' => 9000, 'note' => 'Never approved'], $a)->assertCreated(); // pending: ignored
    $this->postJson('/api/v1/admin/finance/commission-rules', ['scope' => 'category', 'scope_uuid' => (string) Str::uuid7(), 'rate_bps' => 1, 'note' => 'Unknown category'], $a)
        ->assertUnprocessable();
    $this->postJson('/api/v1/admin/finance/commission-rules', ['scope' => 'global', 'scope_uuid' => $phones, 'rate_bps' => 1, 'note' => 'Global with scope'], $a)
        ->assertUnprocessable();

    [$biz] = makeBusiness('approved');
    $android = makeProduct($biz, categorySlug: 'android');
    $tv = makeProduct($biz, categorySlug: 'electronics');
    $shirt = makeProduct($biz, categorySlug: 'fashion');
    $rates = app(CommissionRates::class)->forProducts($biz->id, [$android->uuid, $tv->uuid, $shirt->uuid]);
    $phonesHighId = DB::table('commission_rules')->where('uuid', $phonesHigh)->value('id');
    expect($rates[$android->uuid]->bps)->toBe(850)->and($rates[$android->uuid]->ruleId)->toBe($phonesHighId)
        ->and($rates[$tv->uuid]->bps)->toBe(700)
        ->and($rates[$shirt->uuid]->bps)->toBe(300)
        ->and($rates[$shirt->uuid]->of(12345))->toBe(370);

    // Retiring ends a rule (one admin, audited); a new rule for the business beats every category rule.
    $this->postJson("/api/v1/admin/finance/commission-rules/$phonesHigh/retire", ['reason' => 'Promotion ended'], $a)->assertOk()->assertJsonPath('data.status', 'retired');
    $this->postJson("/api/v1/admin/finance/commission-rules/$phonesHigh/retire", ['reason' => 'Promotion ended'], $a)->assertStatus(409)->assertJsonPath('code', 'RULE_STATUS_CONFLICT');
    expect(app(CommissionRates::class)->forProducts($biz->id, [$android->uuid])[$android->uuid]->bps)->toBe(800);
    activeRule($a, $b, ['scope' => 'business', 'scope_uuid' => $biz->uuid, 'rate_bps' => 150]);
    expect(app(CommissionRates::class)->forProducts($biz->id, [$android->uuid, $shirt->uuid])[$shirt->uuid]->bps)->toBe(150);

    // A rejected rule never applies; rule listing shows scope uuids, not internal ids.
    $r = $this->postJson('/api/v1/admin/finance/commission-rules', ['scope' => 'global', 'rate_bps' => 5000, 'note' => 'Too high'], $a)->json('data.uuid');
    $this->postJson("/api/v1/admin/finance/commission-rules/$r/reject", ['reason' => 'Not agreed with stores'], $b)->assertOk()->assertJsonPath('data.status', 'rejected');
    $this->postJson("/api/v1/admin/finance/commission-rules/$r/approve", [], $b)->assertStatus(409);
    $res = $this->getJson('/api/v1/admin/finance/commission-rules?status=active', $a)->assertOk();
    recordFixture('admin-commission-rules', $res);
    $list = collect($res->json('data'));
    expect($list->firstWhere('scope', 'business')['scope_uuid'])->toBe($biz->uuid)
        ->and($list->firstWhere('uuid', $global)['scope_uuid'])->toBeNull()
        ->and(json_encode($list))->not->toContain('"scope_id"');
});

it('keeps finance to finance staff and each business to its own statement', function () {
    $this->getJson('/api/v1/admin/finance/journal', bearer(adminToken('admin_ops')))->assertForbidden();
    $this->postJson('/api/v1/admin/finance/commission-rules', ['scope' => 'global', 'rate_bps' => 100, 'note' => 'Support cannot'], bearer(adminToken('admin_support')))
        ->assertForbidden();
    $this->getJson('/api/v1/admin/finance/journal', bearer(adminToken('admin_super')))->assertOk();

    $mine = makeShop();
    $other = makeShop();
    $vf = fn ($s) => "/api/v1/vendor/businesses/{$s['business']->uuid}/finance";
    // Another business's statement and payouts do not exist for this owner.
    $this->getJson($vf($other).'/statement', bearer($mine['token']))->assertNotFound();
    $this->getJson($vf($other).'/payouts', bearer($mine['token']))->assertNotFound();
    $this->postJson($vf($other).'/payouts', ['amount' => 1], bearer($mine['token']) + idem())->assertNotFound();
    $this->getJson('/api/v1/vendor/businesses/'.Str::uuid7().'/finance/statement', bearer($mine['token']))->assertNotFound();

    [, , $staff] = addMember($mine['business'], 'staff');
    [, , $manager] = addMember($mine['business'], 'manager');
    $this->getJson($vf($mine).'/statement', bearer($staff))->assertForbidden()->assertJsonPath('code', 'VENDOR_ROLE_FORBIDDEN');
    $this->getJson($vf($mine).'/statement', bearer($manager))->assertOk()->assertJsonPath('data.payable.amount', 0);
    $this->postJson($vf($mine).'/payouts', ['amount' => 1], bearer($manager) + idem())->assertForbidden();
    $this->postJson($vf($mine).'/payouts', ['amount' => 1], bearer($mine['token']) + idem())
        ->assertStatus(422)->assertJsonPath('code', 'AMOUNT_EXCEEDS_BALANCE')->assertJsonPath('available', 0);
})->group('scenario-22');
