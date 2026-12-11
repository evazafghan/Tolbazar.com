<?php

use App\Modules\Identity\Models\User;
use App\Modules\Orders\Services\PickupCodes;
use App\Modules\Shared\Admin\WorkQueues;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;

/*
 * Phase 13 admin API (ADMIN_DASHBOARD.md §3): permissions per admin role, dashboard, reports, users, orders and
 * the audit log.
 */

function adminUser(string $role): array
{
    $u = User::factory()->withRole($role)->create(['name' => 'Staff '.$role]);

    return [$u, tokenFor($u, 'web_admin')];
}

/** A pickup order by $t's customer at $shop. Returns the customer order JSON. */
function adminPickupOrder(array $shop, string $t, int $qty = 1): array
{
    addToCart($t, $shop['offer'], $qty);
    $q = test()->postJson('/api/v1/checkout/quote', [], bearer($t))->assertOk()->json('data');

    return test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data');
}

/** A vendor-delivery order to a Kabul address. */
function adminDeliveryOrder(array $shop, User $u, string $t, int $qty = 1): array
{
    enableVendorDelivery($shop['store']);
    $a = makeAddress($u);
    addToCart($t, $shop['offer'], $qty);
    $q = test()->postJson('/api/v1/checkout/quote', ['address_id' => $a->uuid], bearer($t))->assertOk()->json('data');
    expect($q['groups'][0]['fulfillment']['method'])->toBe('vendor_delivery');

    return test()->postJson('/api/v1/orders', ['quote_id' => $q['quote_id'], 'payment_method' => 'cod'], bearer($t) + idem())
        ->assertCreated()->json('data');
}

it('allows each admin endpoint only to the roles that hold its permission', function () {
    $tokens = [];
    foreach (['admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator'] as $role) {
        $tokens[$role] = adminUser($role)[1];
    }
    [$someone] = makeCustomer();
    $all = array_keys($tokens);
    $matrix = [
        '/api/v1/admin/me' => $all,
        '/api/v1/admin/dashboard' => $all,
        '/api/v1/admin/reports/sales' => ['admin_super', 'admin_ops', 'admin_finance'],
        '/api/v1/admin/reports/finance' => ['admin_super', 'admin_finance'],
        '/api/v1/admin/users' => ['admin_super', 'admin_ops', 'admin_support'],
        "/api/v1/admin/users/{$someone->uuid}" => ['admin_super', 'admin_ops', 'admin_support'],
        '/api/v1/admin/orders' => ['admin_super', 'admin_ops', 'admin_finance', 'admin_support'],
        '/api/v1/admin/audit-logs' => ['admin_super'],
    ];
    foreach ($matrix as $url => $allowed) {
        foreach ($tokens as $role => $token) {
            $status = $this->getJson($url, bearer($token))->status();
            expect($status)->toBe(in_array($role, $allowed, true) ? 200 : 403, "$role $url");
        }
        $this->getJson($url)->assertUnauthorized();
    }
    // A customer token never reaches admin routes, even with an admin role.
    $u = User::factory()->withRole('admin_super')->create();
    $this->getJson('/api/v1/admin/dashboard', bearer(tokenFor($u, 'customer')))->assertForbidden();
    $this->putJson("/api/v1/admin/users/{$someone->uuid}/roles", ['roles' => [], 'reason' => 'checking'], bearer($tokens['admin_ops']))->assertForbidden();
})->group('scenario-22');

it('shows the signed-in admin with roles and permissions, and only their own queues', function () {
    [, $mod] = adminUser('admin_moderator');
    $me = $this->getJson('/api/v1/admin/me', bearer($mod))->assertOk()->json('data');
    expect($me['roles'])->toBe(['admin_moderator'])
        ->and($me['permissions'])->toContain('products.review', 'auctions.moderate', 'ratings.moderate', 'dashboard.view')
        ->and($me['permissions'])->not->toContain('finance.view', 'users.manage', 'reports.view')
        ->and($me)->not->toHaveKey('id');

    // Two products and a business wait for review.
    [$b] = makeBusiness('pending_review');
    makeProduct($b, 'pending_review');
    makeProduct($b, 'pending_review');

    $d = $this->getJson('/api/v1/admin/dashboard', bearer($mod))->assertOk()->json('data');
    $queues = collect($d['queues'])->pluck('count', 'key');
    expect($queues->keys()->all())->toBe(['products', 'auctions', 'auction_disputes', 'ratings_held', 'rating_reports'])
        ->and($queues['products'])->toBe(2)
        ->and($d['kpis'])->toBeNull();

    [, $super] = adminUser('admin_super');
    $d = $this->getJson('/api/v1/admin/dashboard', bearer($super))->assertOk()->json('data');
    $queues = collect($d['queues'])->pluck('count', 'key');
    expect($queues->keys()->all())->toEqualCanonicalizing(app(WorkQueues::class)->keys())
        ->and($queues['businesses'])->toBe(1)
        ->and($d['kpis']['by_day'])->toHaveCount(14);
    recordFixture('admin-me', $this->getJson('/api/v1/admin/me', bearer($super)));
});

it('reports sales by day, province, store and payment method, also as CSV', function () {
    $a = makeShop(price: 100000, stock: 20);
    $b = makeShop(price: 30000, stock: 20);
    [$cu, $ct] = makeCustomer();
    adminDeliveryOrder($a, $cu, $ct, 2);            // 2 000 AFN goods + 50 AFN delivery, Kabul
    $p = adminPickupOrder($b, $ct, 1);              // 300 AFN, pickup
    $cancelled = adminPickupOrder($b, $ct, 1);      // cancelled below
    $this->postJson("/api/v1/orders/{$cancelled['uuid']}/vendor-orders/{$cancelled['vendor_orders'][0]['uuid']}/cancel",
        ['reason_code' => 'changed_mind'], bearer($ct))->assertOk();

    [, $fin] = adminUser('admin_finance');
    $r = $this->getJson('/api/v1/admin/reports/sales', bearer($fin))->assertOk()->json('data');
    $today = now('Asia/Kabul')->format('Y-m-d');
    expect($r['to'])->toBe($today)
        ->and($r['by_day'])->toHaveCount(30)
        ->and($r['totals']['store_orders'])->toBe(3)
        ->and($r['totals']['orders'])->toBe(3)
        ->and($r['totals']['cancelled'])->toBe(1)
        ->and($r['totals']['goods']['amount'])->toBe(230000)
        ->and($r['totals']['completed_goods']['amount'])->toBe(0)
        ->and($r['totals']['delivery_fees']['amount'])->toBe(5000)
        ->and(end($r['by_day'])['date'])->toBe($today)
        ->and(end($r['by_day'])['goods']['amount'])->toBe(230000)
        ->and($r['by_day'][0]['store_orders'])->toBe(0);

    $prov = collect($r['by_province'])->keyBy(fn ($x) => $x['province']['code'] ?? 'pickup');
    expect($prov['AF-KAB']['goods']['amount'])->toBe(200000)->and($prov['pickup']['goods']['amount'])->toBe(30000);
    expect($r['top_stores'][0]['store']['uuid'])->toBe($a['store']->uuid)
        ->and($r['top_stores'][1]['store']['uuid'])->toBe($b['store']->uuid)
        ->and($r['by_payment_method'][0]['payment_method'])->toBe('cod');

    // A range without the orders is empty.
    $old = $this->getJson('/api/v1/admin/reports/sales?from=2026-01-01&to=2026-01-31', bearer($fin))->assertOk()->json('data');
    expect($old['by_day'])->toHaveCount(31)->and($old['totals']['store_orders'])->toBe(0);

    $csv = $this->get("/api/v1/admin/reports/sales?format=csv&from=$today&to=$today", bearer($fin))->assertOk();
    expect($csv->headers->get('Content-Type'))->toStartWith('text/csv')
        ->and($csv->headers->get('Content-Disposition'))->toContain("tolbazar-sales-$today-$today.csv");
    expect(explode("\n", trim($csv->getContent())))->toBe([
        'date,store_orders,orders,cancelled,goods,completed_goods,delivery_fees,discounts,currency',
        "$today,3,3,1,230000,0,5000,0,AFN",
    ]);

    $this->getJson('/api/v1/admin/reports/sales?from=2025-01-01&to=2026-12-01', bearer($fin))
        ->assertStatus(422)->assertJsonPath('code', 'REPORT_RANGE_TOO_LONG');
    $this->getJson('/api/v1/admin/reports/sales?from=2026-12-05&to=2026-12-01', bearer($fin))->assertStatus(422);
    recordFixture('admin-sales-report', $this->getJson("/api/v1/admin/reports/sales?from=$today&to=$today", bearer($fin)));

    $f = $this->getJson('/api/v1/admin/reports/finance', bearer($fin))->assertOk()->json('data');
    expect($f['balances'])->toHaveKeys(['cash', 'cod_held_by_drivers', 'vendor_payable'])
        ->and($f['pending']['vendor_payouts_count'])->toBe(0);
    recordFixture('admin-finance-report', $this->getJson('/api/v1/admin/reports/finance', bearer($fin)));

    // KPIs on the dashboard.
    $d = $this->getJson('/api/v1/admin/dashboard', bearer($fin))->assertOk()->json('data');
    expect($d['kpis']['today']['store_orders'])->toBe(3)
        ->and($d['kpis']['today']['goods']['amount'])->toBe(230000)
        // The customer and both shop owners signed up as customers today.
        ->and($d['kpis']['today']['new_customers'])->toBe(User::role('customer')->count())
        ->and(User::role('customer')->count())->toBe(3);
    recordFixture('admin-dashboard', ['data' => $d]);

    // Orders: search, filter, detail.
    [, $sup] = adminUser('admin_support');
    $list = $this->getJson('/api/v1/admin/orders', bearer($sup))->assertOk()->json('data');
    expect($list)->toHaveCount(3)->and($list[0]['customer']['uuid'])->toBe($cu->uuid);
    expect($this->getJson("/api/v1/admin/orders?q={$p['number']}", bearer($sup))->json('data'))->toHaveCount(1);
    expect($this->getJson('/api/v1/admin/orders?q='.urlencode($cu->phone), bearer($sup))->json('data'))->toHaveCount(3);
    expect($this->getJson('/api/v1/admin/orders?q=0799999999', bearer($sup))->json('data'))->toHaveCount(0);
    expect($this->getJson('/api/v1/admin/orders?status=cancelled', bearer($sup))->json('data'))->toHaveCount(1);
    expect($this->getJson("/api/v1/admin/orders?customer={$cu->uuid}&from=$today&to=$today", bearer($sup))->json('data'))->toHaveCount(3);
    recordFixture('admin-orders', $this->getJson('/api/v1/admin/orders?limit=2', bearer($sup)));

    $o = $this->getJson("/api/v1/admin/orders/{$p['uuid']}", bearer($sup))->assertOk();
    expect($o->json('data.vendor_orders.0.history.0.status'))->toBe('placed')
        ->and($o->json('data.vendor_orders.0'))->not->toHaveKey('pickup')
        // As a JSON value: the bare six digits can occur by chance inside an order number (it has the date).
        ->and($o->getContent())->not->toContain('"'.PickupCodes::for($p['vendor_orders'][0]['uuid']).'"');
    recordFixture('admin-order', $o);
    $this->getJson('/api/v1/admin/orders/'.Str::uuid(), bearer($sup))->assertNotFound();
    $this->getJson('/api/v1/admin/orders/not-a-uuid', bearer($sup))->assertNotFound();
});

it('suspends and reinstates users, signing them out everywhere, with audit records', function () {
    [$cust, $ct] = makeCustomer();
    [$ops, $ot] = adminUser('admin_ops');
    [$super, $st] = adminUser('admin_super');
    [$fin] = adminUser('admin_finance');

    $found = $this->getJson('/api/v1/admin/users?q='.urlencode($cust->phone), bearer($ot))->assertOk()->json('data');
    expect($found)->toHaveCount(1)->and($found[0]['uuid'])->toBe($cust->uuid)->and($found[0])->not->toHaveKey('id');
    expect(collect($this->getJson('/api/v1/admin/users?role=admin', bearer($ot))->json('data'))->pluck('uuid'))
        ->toContain($ops->uuid, $super->uuid, $fin->uuid)->not->toContain($cust->uuid);
    $shown = $this->getJson("/api/v1/admin/users/{$cust->uuid}", bearer($ot))->assertOk();
    expect($shown->json('data.sessions'))->toHaveCount(1);
    recordFixture('admin-user', $shown);
    recordFixture('admin-users', $this->getJson('/api/v1/admin/users?limit=3', bearer($ot)));

    $this->postJson("/api/v1/admin/users/{$cust->uuid}/suspend", ['reason' => 'no'], bearer($ot))->assertStatus(422);
    $s = $this->postJson("/api/v1/admin/users/{$cust->uuid}/suspend", ['reason' => 'Fraud reports from stores'], bearer($ot))->assertOk();
    expect($s->json('data.status'))->toBe('suspended')->and($s->json('data.sessions'))->toBe([]);
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/me', bearer($ct))->assertUnauthorized();
    $this->postJson("/api/v1/admin/users/{$cust->uuid}/suspend", ['reason' => 'Fraud reports again'], bearer($ot))
        ->assertStatus(409)->assertJsonPath('code', 'USER_STATUS_CONFLICT');
    $this->postJson("/api/v1/admin/users/{$cust->uuid}/reinstate", ['reason' => 'Checked with the stores'], bearer($ot))
        ->assertOk()->assertJsonPath('data.status', 'active');

    // Nobody acts on their own account; only a super admin acts on staff.
    $this->postJson("/api/v1/admin/users/{$ops->uuid}/suspend", ['reason' => 'Testing myself'], bearer($ot))
        ->assertStatus(409)->assertJsonPath('code', 'ADMIN_SELF_ACTION');
    $this->postJson("/api/v1/admin/users/{$fin->uuid}/suspend", ['reason' => 'Ops cannot do this'], bearer($ot))
        ->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    $this->postJson("/api/v1/admin/users/{$fin->uuid}/suspend", ['reason' => 'Left the company'], bearer($st))->assertOk();
    $this->postJson('/api/v1/admin/users/'.Str::uuid().'/suspend', ['reason' => 'Unknown account'], bearer($st))->assertNotFound();

    expect(DB::table('audit_logs')->where('action', 'admin.user_suspended')->count())->toBe(2)
        ->and(DB::table('audit_logs')->where('action', 'admin.user_reinstated')->count())->toBe(1);
});

it('changes admin roles only by a super admin, never their own, and keeps one super admin', function () {
    [$super, $st] = adminUser('admin_super');
    [$mod, $mt] = adminUser('admin_moderator');
    [$cust] = makeCustomer();

    $r = $this->putJson("/api/v1/admin/users/{$cust->uuid}/roles", ['roles' => ['admin_support'], 'reason' => 'New support hire'], bearer($st))->assertOk();
    expect($r->json('data.roles'))->toEqualCanonicalizing(['customer', 'admin_support']);
    $this->putJson("/api/v1/admin/users/{$cust->uuid}/roles", ['roles' => ['customer'], 'reason' => 'Not an admin role'], bearer($st))->assertStatus(422);
    $this->putJson("/api/v1/admin/users/{$super->uuid}/roles", ['roles' => [], 'reason' => 'Stepping down now'], bearer($st))
        ->assertStatus(409)->assertJsonPath('code', 'ADMIN_SELF_ACTION');
    $this->putJson('/api/v1/admin/users/'.Str::uuid().'/roles', ['roles' => [], 'reason' => 'Unknown account'], bearer($st))->assertNotFound();

    // The moderator loses every admin role: their admin session ends at once.
    $this->putJson("/api/v1/admin/users/{$mod->uuid}/roles", ['roles' => [], 'reason' => 'Contract ended'], bearer($st))
        ->assertOk()->assertJsonPath('data.roles', []);
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/admin/me', bearer($mt))->assertUnauthorized();
    expect(DB::table('audit_logs')->where('action', 'admin.roles_changed')->count())->toBe(2);

    // Defence in depth: if roles.manage were ever granted to another role, the last active super admin stays.
    Role::findByName('admin_ops', 'web')->givePermissionTo('roles.manage');
    [, $ot] = adminUser('admin_ops');
    [$other] = adminUser('admin_super');
    DB::table('users')->where('id', $other->id)->update(['status' => 'suspended']); // suspended supers do not count
    $this->putJson("/api/v1/admin/users/{$super->uuid}/roles", ['roles' => ['admin_ops'], 'reason' => 'Should be refused'], bearer($ot))
        ->assertStatus(409)->assertJsonPath('code', 'LAST_SUPER_ADMIN');
    DB::table('users')->where('id', $other->id)->update(['status' => 'active']);
    $this->putJson("/api/v1/admin/users/{$super->uuid}/roles", ['roles' => ['admin_ops'], 'reason' => 'Another super remains'], bearer($ot))->assertOk();
});

it('shows the audit log to super admins without internal ids', function () {
    [$cust] = makeCustomer();
    [, $st] = adminUser('admin_super');
    [$ops, $ot] = adminUser('admin_ops');
    $this->postJson("/api/v1/admin/users/{$cust->uuid}/suspend", ['reason' => 'Fraud reports from stores'], bearer($ot))->assertOk();

    $log = $this->getJson('/api/v1/admin/audit-logs?action=admin.', bearer($st))->assertOk();
    expect($log->json('data'))->toHaveCount(1);
    $row = $log->json('data.0');
    expect($row['action'])->toBe('admin.user_suspended')
        ->and($row['actor']['uuid'])->toBe($ops->uuid)
        ->and($row['subject_type'])->toBe('user')
        ->and($row['after']['reason'])->toBe('Fraud reports from stores')
        ->and($row)->not->toHaveKeys(['id', 'actor_id', 'subject_id']);
    // The ops admin's own sign-in and the suspension are both about a user.
    expect(array_column($this->getJson("/api/v1/admin/audit-logs?actor={$ops->uuid}&subject_type=user", bearer($st))->json('data'), 'action'))
        ->toBe(['admin.user_suspended', 'auth.login']);
    expect(array_column($this->getJson("/api/v1/admin/audit-logs?actor={$ops->uuid}&subject_type=device_session", bearer($st))->json('data'), 'action'))
        ->toBe(['auth.session_revoked']);
    expect($this->getJson('/api/v1/admin/audit-logs?actor='.Str::uuid(), bearer($st))->json('data'))->toBe([]);
    expect($this->getJson('/api/v1/admin/audit-logs?from=2026-01-01&to=2026-01-02', bearer($st))->json('data'))->toBe([]);
    $this->getJson('/api/v1/admin/audit-logs?action=DROP%20TABLE', bearer($st))->assertStatus(422);
    recordFixture('admin-audit-logs', $this->getJson('/api/v1/admin/audit-logs?action=admin.', bearer($st)));
});

it('seeds demo staff who can sign in to the admin site with password and TOTP (dev/test only)', function () {
    Storage::fake((string) config('filesystems.documents_disk', 'documents'));
    $this->seed(DemoStaffSeeder::class);
    $this->seed(DemoStaffSeeder::class); // idempotent

    $challenge = $this->postJson('/api/v1/auth/password/login', ['login' => 'moderator@staff.demo.tolbazar.test',
        'password' => DemoStaffSeeder::PASSWORD, 'device' => ['app' => 'web_admin', 'platform' => 'web']])
        ->assertOk()->assertJsonPath('data.method', 'totp')->json('data.challenge_id');
    $code = app(Google2FA::class)->getCurrentOtp(DemoStaffSeeder::TOTP_SECRET);
    $token = $this->postJson('/api/v1/auth/two-factor/verify', ['challenge_id' => $challenge, 'code' => $code])->assertOk()->json('data.token');

    $this->getJson('/api/v1/admin/me', bearer($token))->assertOk()->assertJsonPath('data.roles', ['admin_moderator']);
    $this->getJson('/api/v1/admin/reports/finance', bearer($token))->assertForbidden();
    expect(User::query()->where('email', 'like', '%@staff.demo.tolbazar.test')->count())->toBe(5)
        ->and(DB::table('businesses')->where('status', 'pending_review')->count())->toBe(1);

    // The pending business has one DEMO licence that a reviewer can open.
    $ops = bearer(adminToken('admin_ops'));
    $business = DB::table('businesses')->where('status', 'pending_review')->value('uuid');
    $doc = $this->getJson("/api/v1/admin/businesses/$business", $ops)->assertOk()->assertJsonCount(1, 'data.documents')
        ->assertJsonPath('data.documents.0.status', 'pending')->json('data.documents.0.uuid');
    $file = $this->get("/api/v1/admin/businesses/$business/documents/$doc/file", $ops)->assertOk();
    expect($file->headers->get('content-type'))->toStartWith('application/pdf')
        ->and($file->streamedContent())->toStartWith('%PDF-1.4');

    app()->detectEnvironment(fn () => 'production');
    expect(fn () => $this->seed(DemoStaffSeeder::class))->toThrow(RuntimeException::class);
});
