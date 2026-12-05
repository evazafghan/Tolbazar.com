<?php

use App\Modules\Inventory\Models\Inventory;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderPlacer;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;

/*
 * Phase 7 exit criterion: two customers order the last unit at the same moment. Two real
 * processes with their own database connections race; the inventory row lock lets exactly
 * one order through and the other gets 409 STOCK_CHANGED. No oversell, nothing left reserved.
 *
 * Unlike tests/Feature, this needs committed data (a second connection cannot see another
 * connection's open transaction), so it cleans up after itself in the *_test database.
 */
beforeEach(function () {
    if (! function_exists('pcntl_fork')) {
        $this->markTestSkipped('pcntl is required for the concurrency test.');
    }
    expect(DB::connection()->getDatabaseName())->toEndWith('_test');
    $this->artisan('migrate', ['--force' => true]);
    wipeCommittedTestData();
});

afterEach(fn () => wipeCommittedTestData());

function wipeCommittedTestData(): void
{
    if (str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
        // TRUNCATE skips the append-only row triggers; CASCADE follows every FK to users.
        DB::statement('TRUNCATE users, outbox_events, processed_events, idempotency_keys, personal_access_tokens, audit_logs RESTART IDENTITY CASCADE');
    }
}

it('sells the last unit exactly once when two customers order it at the same time', function () {
    $shop = makeShop(price: 25000, stock: 1);
    $quotes = [];
    foreach ([1, 2] as $i) {
        [$u, $t] = makeCustomer();
        addToCart($t, $shop['offer'], 1);
        $quotes[$i] = [$u->id, $this->postJson('/api/v1/checkout/quote', [], bearer($t))->assertOk()->json('data.quote_id')];
    }
    $result = tempnam(sys_get_temp_dir(), 'race');
    DB::disconnect(); // each process opens its own connection after the fork

    $pid = pcntl_fork();
    if ($pid === 0) {
        // Child: customer 2 arrives while customer 1's transaction holds the inventory row.
        usleep(300_000);
        $started = microtime(true);
        try {
            app(OrderPlacer::class)->place($quotes[2][0], $quotes[2][1], 'cod', null, 'race-child-0000001');
            $outcome = 'PLACED';
        } catch (ProblemException $e) {
            $outcome = $e->errorCode;
        } catch (Throwable $e) {
            $outcome = 'ERROR '.$e->getMessage();
        }
        file_put_contents($result, json_encode(['outcome' => $outcome, 'waited' => microtime(true) - $started]));
        DB::disconnect();
        posix_kill(posix_getpid(), SIGKILL); // leave without running the parent's shutdown handlers
    }

    // Parent: customer 1 places and keeps the transaction open for a moment before committing.
    DB::transaction(function () use ($quotes) {
        app(OrderPlacer::class)->place($quotes[1][0], $quotes[1][1], 'cod', null, 'race-parent-000001');
        usleep(1_200_000);
    });
    pcntl_waitpid($pid, $status);
    $child = json_decode((string) file_get_contents($result), true);
    unlink($result);

    expect($child['outcome'])->toBe('STOCK_CHANGED')
        ->and($child['waited'])->toBeGreaterThan(0.5) // it really queued behind the row lock
        ->and(Order::count())->toBe(1)
        ->and(Order::first()->user_id)->toBe($quotes[1][0])
        ->and(Inventory::find($shop['offer']->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 1, 'reserved' => 1])
        ->and(DB::table('stock_reservations')->where('status', 'active')->sum('qty'))->toBe(1);
});
