<?php

use App\Modules\Identity\Models\User;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Stars\Services\Redemptions;
use App\Modules\Stars\Services\StarLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Phase 11 (STARS_ENGINE.md §2, §4): one customer redeems twice at the same moment (two
 * devices, two Idempotency-Keys) with Stars for only one reward. Two real processes race; the
 * wallet row lock serialises them, so exactly one coupon is issued and the balance never goes
 * below zero. Committed data, so it cleans up after itself.
 */
beforeEach(function () {
    if (! function_exists('pcntl_fork')) {
        $this->markTestSkipped('pcntl is required for the concurrency test.');
    }
    expect(DB::connection()->getDatabaseName())->toEndWith('_test');
    $this->artisan('migrate', ['--force' => true]);
    wipeCommittedTestData();
});

afterEach(function () {
    wipeCommittedTestData();
});

it('issues exactly one coupon when two redemptions race for the same Stars', function () {
    $customer = User::factory()->withRole('customer')->create();
    [$maker, $checker] = [User::factory()->create(), User::factory()->create()];
    $reward = (string) Str::uuid7();
    DB::table('star_reward_items')->insert([
        'uuid' => $reward, 'name' => json_encode(['en' => 'Race reward']), 'cost_stars' => 50, 'value_amount' => 5000,
        'valid_days' => 30, 'status' => 'active', 'requested_by' => $maker->id, 'approved_by' => $checker->id,
    ]);
    DB::transaction(fn () => app(StarLedger::class)->credit($customer->id, 'admin_award', 60, 'adjustment:race-test', 0, null));
    $result = tempnam(sys_get_temp_dir(), 'race');
    DB::disconnect();

    $pid = pcntl_fork();
    if ($pid === 0) {
        usleep(300_000); // arrives while the parent's transaction holds the wallet row
        $started = microtime(true);
        try {
            app(Redemptions::class)->redeem($customer->id, $reward, (string) Str::uuid());
            $outcome = 'REDEEMED';
        } catch (ProblemException $e) {
            $outcome = $e->errorCode;
        } catch (Throwable $e) {
            $outcome = 'ERROR '.$e->getMessage();
        }
        file_put_contents($result, json_encode(['outcome' => $outcome, 'waited' => microtime(true) - $started]));
        DB::disconnect();
        posix_kill(posix_getpid(), SIGKILL);
    }

    DB::transaction(function () use ($customer, $reward) {
        app(Redemptions::class)->redeem($customer->id, $reward, (string) Str::uuid());
        usleep(1_200_000);
    });
    pcntl_waitpid($pid, $status);
    $child = json_decode((string) file_get_contents($result), true);
    unlink($result);

    $wallet = DB::table('customer_star_wallets')->where('user_id', $customer->id)->first();
    expect($child['outcome'])->toBe('STARS_INSUFFICIENT')
        ->and($child['waited'])->toBeGreaterThan(0.5)
        ->and(DB::table('coupons')->where('user_id', $customer->id)->count())->toBe(1)
        ->and(DB::table('star_redemptions')->where('user_id', $customer->id)->count())->toBe(1)
        ->and((int) $wallet->available)->toBe(10)
        ->and((int) DB::table('star_lots')->where('user_id', $customer->id)->sum('remaining'))->toBe(10);
});
