<?php

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Services\BidPlacer;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Models\User;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Phase 10 scenario 12 (AUCTION_ENGINE.md §3): two customers bid the same amount at the same
 * moment. Two real processes with their own connections race; the auction row lock serialises
 * them, so exactly one bid is accepted and the other is refused against the new minimum.
 * Committed data, so it cleans up after itself.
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

it('accepts exactly one of two equal bids placed at the same time', function () {
    $seller = User::factory()->withRole('customer')->create();
    DB::table('seller_profiles')->insert(['uuid' => (string) Str::uuid7(), 'user_id' => $seller->id, 'display_name' => 'Seller', 'province_id' => 1]);
    $a = new Auction;
    $a->forceFill([
        'uuid' => (string) Str::uuid7(), 'number' => 'AU-TEST-000001', 'seller_id' => $seller->id, 'status' => 'live',
        'title' => ['en' => 'Race'], 'description' => ['en' => 'Race test item'], 'condition' => 'used',
        'category_id' => DB::table('categories')->where('slug', 'electronics')->value('id'), 'province_id' => 1,
        'starting_price_amount' => 100000, 'min_increment_amount' => 5000,
        'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(), 'original_ends_at' => now()->addDay(),
        'snipe_window_seconds' => 120, 'snipe_extension_seconds' => 120, 'max_extensions' => 10,
    ])->save();
    $users = app(UserDirectory::class);
    $b1 = $users->find(User::factory()->withRole('customer')->create()->id);
    $b2 = $users->find(User::factory()->withRole('customer')->create()->id);
    $result = tempnam(sys_get_temp_dir(), 'race');
    DB::disconnect();

    $pid = pcntl_fork();
    if ($pid === 0) {
        usleep(300_000); // arrives while the parent's transaction holds the auction row
        $started = microtime(true);
        try {
            app(BidPlacer::class)->place($a->uuid, $b2, 100000, (string) Str::uuid(), null);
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

    DB::transaction(function () use ($a, $b1) {
        app(BidPlacer::class)->place($a->uuid, $b1, 100000, (string) Str::uuid(), null);
        usleep(1_200_000);
    });
    pcntl_waitpid($pid, $status);
    $child = json_decode((string) file_get_contents($result), true);
    unlink($result);

    $row = DB::table('auctions')->where('id', $a->id)->first();
    expect($child['outcome'])->toBe('BID_BELOW_MINIMUM')
        ->and($child['waited'])->toBeGreaterThan(0.5)
        ->and(DB::table('auction_bids')->where('auction_id', $a->id)->pluck('bidder_id')->all())->toBe([$b1->id])
        ->and((int) $row->bid_count)->toBe(1)
        ->and((int) $row->current_price_amount)->toBe(100000);
})->group('scenario-12');
