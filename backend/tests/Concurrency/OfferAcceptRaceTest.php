<?php

use App\Modules\Delivery\Services\Couriers;
use App\Modules\Delivery\Services\JobFlow;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;

/*
 * Phase 8 exit criterion (DELIVERY_ENGINE.md §4): two drivers accept the same job at the same
 * moment. Two real processes with their own connections race; the job row lock lets exactly one
 * through and the other gets 409 OFFER_TAKEN. Committed data, so it cleans up after itself.
 */
beforeEach(function () {
    if (! function_exists('pcntl_fork')) {
        $this->markTestSkipped('pcntl is required for the concurrency test.');
    }
    expect(DB::connection()->getDatabaseName())->toEndWith('_test');
    $this->artisan('migrate', ['--force' => true]);
    wipeCommittedTestData();
    DB::statement('TRUNCATE delivery_zones, delivery_fee_rules RESTART IDENTITY CASCADE');
});

afterEach(function () {
    wipeCommittedTestData();
    if (str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
        DB::statement('TRUNCATE delivery_zones, delivery_fee_rules RESTART IDENTITY CASCADE');
    }
});

it('gives a job to exactly one of two drivers accepting at the same time', function () {
    [$u1] = onlineDriver(34.531, 69.171);
    [$u2] = onlineDriver(34.5305, 69.1705);
    [, , , , $job] = readyDeliveryOrder();
    $offers = DB::table('delivery_offers')->where('delivery_job_id', $job->id)->pluck('uuid', 'driver_id');
    expect($offers)->toHaveCount(2);
    $c1 = app(Couriers::class)->forUser($u1->id);
    $c2 = app(Couriers::class)->forUser($u2->id);
    $result = tempnam(sys_get_temp_dir(), 'race');
    DB::disconnect();

    $pid = pcntl_fork();
    if ($pid === 0) {
        usleep(300_000); // arrives while the parent's transaction holds the job row
        $started = microtime(true);
        try {
            app(JobFlow::class)->accept($c2->driver, $offers[$c2->driver->id]);
            $outcome = 'ACCEPTED';
        } catch (ProblemException $e) {
            $outcome = $e->errorCode;
        } catch (Throwable $e) {
            $outcome = 'ERROR '.$e->getMessage();
        }
        file_put_contents($result, json_encode(['outcome' => $outcome, 'waited' => microtime(true) - $started]));
        DB::disconnect();
        posix_kill(posix_getpid(), SIGKILL);
    }

    DB::transaction(function () use ($c1, $offers) {
        app(JobFlow::class)->accept($c1->driver, $offers[$c1->driver->id]);
        usleep(1_200_000);
    });
    pcntl_waitpid($pid, $status);
    $child = json_decode((string) file_get_contents($result), true);
    unlink($result);

    expect($child['outcome'])->toBe('OFFER_TAKEN')
        ->and($child['waited'])->toBeGreaterThan(0.5)
        ->and(DB::table('delivery_assignments')->where('delivery_job_id', $job->id)->pluck('driver_id')->all())->toBe([$c1->driver->id])
        ->and(DB::table('delivery_jobs')->where('id', $job->id)->value('status'))->toBe('assigned')
        ->and(DB::table('delivery_offers')->where('delivery_job_id', $job->id)->pluck('response', 'driver_id')->all())
        ->toEqual([$c1->driver->id => 'accepted', $c2->driver->id => 'expired']);
});
