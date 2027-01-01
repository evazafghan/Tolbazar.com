<?php

use App\Modules\Finance\Services\Account;
use App\Modules\Identity\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Phase 10 (AUCTION_ENGINE.md): scenarios 10–13 plus the rules around them. Times that the
 * bid path reads from the database clock are moved with SQL, not time travel.
 */

/** A customer with an active seller profile. @return array{0: User, 1: array} */
function auctionSeller(): array
{
    [$u, $t] = makeCustomer();
    test()->putJson('/api/v1/me/seller-profile', ['display_name' => 'Karim Shop', 'province' => 'AF-KAB'], bearer($t))->assertCreated();

    return [$u, bearer($t)];
}

function auctionBody(array $over = []): array
{
    return array_merge([
        'title' => ['ps' => 'زوړ ګرځنده تلیفون', 'en' => 'Used phone'],
        'description' => ['ps' => 'ښه حالت، بکس او چارجر ورسره', 'en' => 'Good condition, with box and charger'],
        'condition' => 'used',
        'category_uuid' => DB::table('categories')->where('slug', 'electronics')->value('uuid'),
        'province' => 'AF-KAB',
        'starting_price' => 100000, 'min_increment' => 5000, 'duration_hours' => 24,
    ], $over);
}

/** A draft with one photo, submitted and approved: live now. Returns its uuid. */
function liveAuction(array $seller, array $over = []): string
{
    $uuid = test()->postJson('/api/v1/me/auctions', auctionBody($over), $seller)->assertCreated()->json('data.uuid');
    test()->post("/api/v1/me/auctions/$uuid/images", ['image' => fakeJpeg()], $seller + ['Accept' => 'application/json'])->assertCreated();
    test()->postJson("/api/v1/me/auctions/$uuid/submit", [], $seller)->assertOk()->assertJsonPath('data.status', 'pending_review');
    test()->postJson("/api/v1/admin/auctions/$uuid/approve", [], bearer(adminToken('admin_moderator')))->assertOk()->assertJsonPath('data.status', 'live');

    return $uuid;
}

function placeBid(array $who, string $uuid, int $amount, ?string $key = null)
{
    return test()->postJson("/api/v1/auctions/$uuid/bids", ['amount' => $amount], $who + ['Idempotency-Key' => $key ?? (string) Str::uuid()]);
}

/** Ends the auction by the database clock and runs the closer. */
function endAuction(string $uuid): void
{
    DB::update("UPDATE auctions SET starts_at = clock_timestamp() - interval '2 hours', ends_at = clock_timestamp() - interval '1 second' WHERE uuid = ?", [$uuid]);
    test()->artisan('auctions:close-due')->assertSuccessful();
}

function bidder(): array
{
    [$u, $t] = makeCustomer();

    return [$u, bearer($t)];
}

it('scenario 10: a customer lists an auction that goes live after moderation', function () {
    [, $seller] = auctionSeller();
    [, $other] = auctionSeller();
    $uuid = test()->postJson('/api/v1/me/auctions', auctionBody(['reserve_price' => 150000]), $seller)->assertCreated()
        ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.reserve.amount.amount', 150000)->json('data.uuid');

    // Not public, and not visible to another seller.
    $this->getJson("/api/v1/auctions/$uuid")->assertNotFound();
    $this->getJson("/api/v1/me/auctions/$uuid", $other)->assertNotFound();
    $this->patchJson("/api/v1/me/auctions/$uuid", ['starting_price' => 1], $other)->assertNotFound();

    // A photo is required before review.
    $this->postJson("/api/v1/me/auctions/$uuid/submit", [], $seller)->assertStatus(422)->assertJsonPath('code', 'AUCTION_IMAGE_REQUIRED');
    $this->post("/api/v1/me/auctions/$uuid/images", ['image' => fakeJpeg()], $seller + ['Accept' => 'application/json'])->assertCreated();
    $this->postJson("/api/v1/me/auctions/$uuid/submit", [], $seller)->assertOk();
    $this->patchJson("/api/v1/me/auctions/$uuid", ['starting_price' => 1], $seller)->assertStatus(409)->assertJsonPath('code', 'AUCTION_STATUS_CONFLICT');

    // Moderation needs auctions.moderate.
    $this->postJson("/api/v1/admin/auctions/$uuid/approve", [], $seller)->assertForbidden();
    $this->postJson("/api/v1/admin/auctions/$uuid/approve", [], bearer(adminToken('admin_finance')))->assertForbidden();
    $mod = bearer(adminToken('admin_moderator'));
    recordFixture('admin-auctions', $this->getJson('/api/v1/admin/auctions', $mod)->assertOk()->assertJsonPath('data.0.uuid', $uuid));
    $this->postJson("/api/v1/admin/auctions/$uuid/approve", [], $mod)->assertOk()->assertJsonPath('data.status', 'live');

    // Public: listed, reserve amount hidden.
    $this->getJson('/api/v1/auctions')->assertOk()->assertJsonPath('data.0.uuid', $uuid)->assertJsonPath('meta.total', 1);
    $public = $this->getJson("/api/v1/auctions/$uuid")->assertOk()->assertJsonPath('data.reserve', ['has_reserve' => true, 'met' => false]);
    expect($public->json('data.seller.display_name'))->toBe('Karim Shop')->and(json_encode($public->json()))->not->toContain('150000');

    // A rejected one never becomes public.
    $r = $this->postJson('/api/v1/me/auctions', auctionBody(), $seller)->json('data.uuid');
    $this->post("/api/v1/me/auctions/$r/images", ['image' => fakeJpeg()], $seller + ['Accept' => 'application/json']);
    $this->postJson("/api/v1/me/auctions/$r/submit", [], $seller)->assertOk();
    $this->postJson("/api/v1/admin/auctions/$r/reject", ['reason' => 'Photo does not show the item'], $mod)->assertOk()->assertJsonPath('data.status', 'rejected');
    $this->getJson("/api/v1/auctions/$r")->assertNotFound();
})->group('scenario-10');

it('requires a seller profile and a verified phone to sell', function () {
    [, $t] = makeCustomer();
    $this->postJson('/api/v1/me/auctions', auctionBody(), bearer($t))->assertForbidden()->assertJsonPath('code', 'SELLER_PROFILE_REQUIRED');
    $u = User::factory()->withRole('customer')->create(['phone_verified_at' => null]);
    $this->putJson('/api/v1/me/seller-profile', ['display_name' => 'Nope', 'province' => 'AF-KAB'], bearer(tokenFor($u)))
        ->assertForbidden()->assertJsonPath('code', 'PHONE_NOT_VERIFIED');
});

it('scenario 11: another customer bids; bids follow the rules and bidders stay masked', function () {
    [$sellerUser, $seller] = auctionSeller();
    $uuid = liveAuction($seller, ['reserve_price' => 150000]);
    [$u1, $b1] = bidder();
    [, $b2] = bidder();

    placeBid($seller, $uuid, 100000)->assertForbidden()->assertJsonPath('code', 'SELF_BID');
    placeBid($b1, $uuid, 99999)->assertStatus(422)->assertJsonPath('code', 'BID_BELOW_MINIMUM')->assertJsonPath('minimum', 100000);
    placeBid($b1, $uuid, 100000 * 10 + 1)->assertStatus(422)->assertJsonPath('code', 'BID_TOO_HIGH');

    $key = (string) Str::uuid();
    placeBid($b1, $uuid, 100000, $key)->assertCreated()->assertJsonPath('data.auction.current_price.amount', 100000)
        ->assertJsonPath('data.auction.viewer.is_leading', true);
    placeBid($b1, $uuid, 100000, $key)->assertCreated(); // replay: the stored response, no second bid
    expect(DB::table('auction_bids')->count())->toBe(1);
    placeBid($b1, $uuid, 110000, $key)->assertStatus(422)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
    placeBid($b1, $uuid, 110000)->assertStatus(409)->assertJsonPath('code', 'ALREADY_HIGHEST_BIDDER');
    placeBid($b2, $uuid, 104999)->assertStatus(422)->assertJsonPath('minimum', 105000);
    placeBid($b2, $uuid, 105000)->assertCreated();
    placeBid($b1, $uuid, 160000)->assertCreated()->assertJsonPath('data.auction.reserve.met', true);
    $this->postJson("/api/v1/auctions/$uuid/bids", ['amount' => 200000], $b2)->assertStatus(400); // Idempotency-Key required

    $a = DB::table('auctions')->where('uuid', $uuid)->first();
    expect($a->bid_count)->toBe(3)->and((int) $a->current_price_amount)->toBe(160000);
    dispatchOutbox();
    expect(DB::table('outbox_events')->where('event', 'auctions.outbid')->count())->toBe(2);

    // History: masked aliases; the viewer sees which bids are theirs.
    $h = $this->getJson("/api/v1/auctions/$uuid/bids", $b1)->assertOk()->json('data');
    expect(array_column($h, 'bidder'))->toBe(['Bidder 1', 'Bidder 2', 'Bidder 1'])
        ->and(array_column($h, 'is_you'))->toBe([true, false, true])
        ->and(json_encode($h))->not->toContain($u1->uuid)->not->toContain((string) $u1->phone);

    // The append-only bid row cannot be edited.
    expect(fn () => DB::transaction(fn () => DB::table('auction_bids')->where('auction_id', $a->id)->update(['amount' => 1])))->toThrow(QueryException::class);

    // The auction page can tell an outbid bidder from someone who never bid.
    $this->getJson("/api/v1/auctions/$uuid", $b2)->assertOk()
        ->assertJsonPath('data.viewer.is_leading', false)->assertJsonPath('data.viewer.has_bid', true);
    $this->getJson("/api/v1/auctions/$uuid", $b1)->assertOk()
        ->assertJsonPath('data.viewer.is_leading', true)->assertJsonPath('data.viewer.has_bid', true);
    [, $b3] = bidder();
    $this->getJson("/api/v1/auctions/$uuid", $b3)->assertOk()->assertJsonPath('data.viewer.has_bid', false);

    // My bids and watchlist.
    $this->getJson('/api/v1/me/auction-bids', $b2)->assertOk()->assertJsonPath('data.0.my_highest_bid.amount', 105000)
        ->assertJsonPath('data.0.viewer.is_leading', false);
    $this->putJson("/api/v1/me/watchlist/auctions/$uuid", [], $b2)->assertNoContent();
    $this->getJson('/api/v1/me/watchlist/auctions', $b2)->assertOk()->assertJsonPath('data.0.viewer.watching', true);
    $this->deleteJson("/api/v1/me/watchlist/auctions/$uuid", [], $b2)->assertNoContent();
    $this->getJson('/api/v1/me/watchlist/auctions', $b2)->assertOk()->assertJsonCount(0, 'data');
    expect($sellerUser->id)->not->toBe($u1->id);
})->group('scenario-11');

it('extends the end of an auction for a bid in the anti-sniping window, up to the limit', function () {
    [, $seller] = auctionSeller();
    $uuid = liveAuction($seller);
    DB::update("UPDATE auctions SET ends_at = clock_timestamp() + interval '60 seconds', max_extensions = 1 WHERE uuid = ?", [$uuid]);
    $before = DB::table('auctions')->where('uuid', $uuid)->value('ends_at');
    [, $b1] = bidder();
    [, $b2] = bidder();

    placeBid($b1, $uuid, 100000)->assertCreated()->assertJsonPath('data.auction.extensions_used', 1);
    $after = DB::table('auctions')->where('uuid', $uuid)->value('ends_at');
    expect(strtotime($after) - strtotime($before))->toBe(120);

    // Window reached again, but no extensions left.
    DB::update("UPDATE auctions SET ends_at = clock_timestamp() + interval '30 seconds' WHERE uuid = ?", [$uuid]);
    $before = DB::table('auctions')->where('uuid', $uuid)->value('ends_at');
    placeBid($b2, $uuid, 105000)->assertCreated()->assertJsonPath('data.auction.extensions_used', 1);
    expect(DB::table('auctions')->where('uuid', $uuid)->value('ends_at'))->toBe($before);

    // After the end: closed to bids even before the closer runs.
    DB::update("UPDATE auctions SET ends_at = clock_timestamp() - interval '1 second', starts_at = clock_timestamp() - interval '2 hours' WHERE uuid = ?", [$uuid]);
    placeBid($b1, $uuid, 110000)->assertStatus(409)->assertJsonPath('code', 'AUCTION_CLOSED');
});

it('scenario 13: closes with the right winner, or unsold below the reserve or without bids', function () {
    [$sellerUser, $seller] = auctionSeller();
    $won = liveAuction($seller, ['reserve_price' => 120000]);
    $below = liveAuction($seller, ['reserve_price' => 500000]);
    $empty = liveAuction($seller);
    [$u1, $b1] = bidder();
    [$u2, $b2] = bidder();
    [, $b3] = bidder();
    placeBid($b1, $won, 100000)->assertCreated();
    placeBid($b2, $won, 130000)->assertCreated();
    placeBid($b1, $below, 200000)->assertCreated();

    // Not ended yet: nothing closes.
    $this->artisan('auctions:close-due')->assertSuccessful();
    expect(DB::table('auctions')->where('uuid', $won)->value('status'))->toBe('live');

    foreach ([$won, $below, $empty] as $a) {
        endAuction($a);
    }
    expect(DB::table('auctions')->whereIn('uuid', [$won, $below, $empty])->pluck('status', 'uuid')->all())
        ->toEqual([$won => 'won', $below => 'unsold', $empty => 'unsold']);
    $tx = DB::table('auction_transactions')->get();
    expect($tx)->toHaveCount(1)
        ->and((int) $tx[0]->buyer_id)->toBe($u2->id)->and((int) $tx[0]->seller_id)->toBe($sellerUser->id)
        ->and((int) $tx[0]->hammer_amount)->toBe(130000)->and($tx[0]->status)->toBe('awaiting_fulfillment');

    // Running again changes nothing.
    $this->artisan('auctions:close-due')->assertSuccessful();
    expect(DB::table('auction_transactions')->count())->toBe(1);

    // The buyer and the seller see each other's phone; a losing bidder sees no transaction.
    $this->getJson('/api/v1/me/auction-transactions?role=buyer', $b2)->assertOk()->assertJsonPath('data.0.role', 'buyer')
        ->assertJsonPath('data.0.counterparty.phone', $sellerUser->phone)->assertJsonMissingPath('data.0.commission');
    $this->getJson('/api/v1/me/auction-transactions', $seller)->assertOk()->assertJsonPath('data.0.counterparty.phone', $u2->phone)
        ->assertJsonPath('data.0.commission.amount.amount', 0);
    $this->getJson('/api/v1/me/auction-transactions', $b1)->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/me/auction-transactions/{$tx[0]->uuid}", $b1)->assertNotFound();
    $this->getJson("/api/v1/me/auction-transactions/{$tx[0]->uuid}", $b3)->assertNotFound();
    expect($u1->id)->not->toBe($u2->id);

    // Ended auctions are public under status=ended.
    $this->getJson('/api/v1/auctions?status=ended')->assertOk()->assertJsonPath('meta.total', 3);
})->group('scenario-13');

it('only cancels an auction without bids', function () {
    [, $seller] = auctionSeller();
    $a = liveAuction($seller);
    $b = liveAuction($seller);
    [, $b1] = bidder();
    placeBid($b1, $a, 100000)->assertCreated();
    $this->postJson("/api/v1/me/auctions/$a/cancel", [], $seller)->assertStatus(409)->assertJsonPath('code', 'AUCTION_HAS_BIDS');
    $this->postJson("/api/v1/admin/auctions/$a/cancel", ['reason' => 'Policy check'], bearer(adminToken('admin_moderator')))
        ->assertStatus(409)->assertJsonPath('code', 'AUCTION_HAS_BIDS');
    $this->postJson("/api/v1/me/auctions/$b/cancel", [], $seller)->assertOk()->assertJsonPath('data.status', 'cancelled');
    placeBid($b1, $b, 100000)->assertStatus(409)->assertJsonPath('code', 'AUCTION_CLOSED');
    expect(fn () => DB::transaction(fn () => DB::table('auctions')->where('uuid', $a)->update(['status' => 'cancelled'])))->toThrow(QueryException::class);
});

it('charges auction commission on completion and blocks new listings until the seller pays it', function () {
    [$a, $b] = array_map(fn () => bearer(tokenFor(User::factory()->withRole('admin_finance')->create(), 'web_admin')), [1, 2]);
    $rule = $this->postJson('/api/v1/admin/finance/commission-rules', ['stream' => 'auction', 'scope' => 'global', 'rate_bps' => 500, 'note' => 'Auction pilot'], $a)
        ->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/admin/finance/commission-rules/$rule/approve", [], $b)->assertOk();
    $this->postJson('/api/v1/admin/finance/commission-rules', ['stream' => 'auction', 'scope' => 'business', 'scope_uuid' => (string) Str::uuid(), 'rate_bps' => 1, 'note' => 'x'], $a)
        ->assertStatus(422);

    [$sellerUser, $seller] = auctionSeller();
    $uuid = liveAuction($seller);
    [, $b1] = bidder();
    placeBid($b1, $uuid, 200000)->assertCreated();
    endAuction($uuid);
    $tx = DB::table('auction_transactions')->first();
    expect((int) $tx->commission_bps_snapshot)->toBe(500)->and((int) $tx->commission_amount)->toBe(10000);

    // Wrong party, wrong method, then the handover and the buyer's confirmation.
    $this->postJson("/api/v1/me/auction-transactions/{$tx->uuid}/handed-over", ['method' => 'pickup'], $b1)->assertForbidden()->assertJsonPath('code', 'AUCTION_PARTY_ONLY');
    $this->postJson("/api/v1/me/auction-transactions/{$tx->uuid}/handed-over", ['method' => 'seller_delivery'], $seller)->assertStatus(422)->assertJsonPath('code', 'FULFILLMENT_NOT_OFFERED');
    $this->postJson("/api/v1/me/auction-transactions/{$tx->uuid}/handed-over", ['method' => 'pickup'], $seller)->assertOk()->assertJsonPath('data.fulfillment_method', 'pickup');
    $this->postJson("/api/v1/me/auction-transactions/{$tx->uuid}/confirm-received", [], $seller)->assertForbidden();
    $this->postJson("/api/v1/me/auction-transactions/{$tx->uuid}/confirm-received", [], $b1)->assertOk()->assertJsonPath('data.status', 'completed');
    dispatchOutbox();
    dispatchOutbox(); // a second delivery posts nothing new

    $entry = DB::table('journal_entries')->where('entry_type', 'auction_commission')->get();
    expect($entry)->toHaveCount(1);
    $lines = DB::table('journal_lines as l')->join('ledger_accounts as acc', 'acc.id', '=', 'l.ledger_account_id')->where('l.journal_entry_id', $entry[0]->id)
        ->pluck('l.debit_amount', 'acc.code')->all();
    expect($lines)->toEqual([Account::sellerCommissionReceivable($sellerUser->id)->code => 10000, 'revenue:commission:auction' => 0]);
    expect(DB::table('commission_transactions')->where('source_type', 'auction_transaction')->where('source_uuid', $tx->uuid)->value('amount'))->toBe(10000);
    $this->getJson('/api/v1/admin/finance/commission-gaps', $a)->assertOk();

    // Owed commission blocks new submissions.
    $next = $this->postJson('/api/v1/me/auctions', auctionBody(), $seller)->json('data.uuid');
    $this->post("/api/v1/me/auctions/$next/images", ['image' => fakeJpeg()], $seller + ['Accept' => 'application/json']);
    $this->postJson("/api/v1/me/auctions/$next/submit", [], $seller)->assertStatus(409)->assertJsonPath('code', 'SELLER_COMMISSION_OWED')->assertJsonPath('owed', 10000);

    // The seller pays at the office: no more than owed, then unblocked.
    $pay = fn (int $amt) => $this->postJson('/api/v1/admin/finance/seller-commission-payments', ['seller_uuid' => $sellerUser->uuid, 'amount' => $amt, 'note' => 'Office'], $a + idem());
    $pay(10001)->assertStatus(422)->assertJsonPath('code', 'AMOUNT_EXCEEDS_BALANCE');
    $pay(10000)->assertCreated()->assertJsonPath('data.amount.amount', 10000);
    recordFixture('admin-seller-commission-payments', $this->getJson('/api/v1/admin/finance/seller-commission-payments', $a)->assertOk()->assertJsonCount(1, 'data'));
    $this->postJson("/api/v1/me/auctions/$next/submit", [], $seller)->assertOk();
    $this->postJson('/api/v1/admin/finance/seller-commission-payments', ['seller_uuid' => $sellerUser->uuid, 'amount' => 1], bearer(adminToken('admin_moderator')) + idem())->assertForbidden();
});

it('handles no-shows and disputes', function () {
    [, $seller] = auctionSeller();
    [, $b1] = bidder();
    $x = liveAuction($seller);
    $y = liveAuction($seller);
    placeBid($b1, $x, 100000)->assertCreated();
    placeBid($b1, $y, 100000)->assertCreated();
    endAuction($x);
    endAuction($y);
    [$tx, $ty] = DB::table('auction_transactions')->orderBy('id')->pluck('uuid')->all();

    // No-show only after the payment due date.
    $this->postJson("/api/v1/me/auction-transactions/$tx/no-show", [], $seller)->assertStatus(409)->assertJsonPath('code', 'PAYMENT_NOT_YET_DUE');
    DB::table('auction_transactions')->where('uuid', $tx)->update(['payment_due_at' => now()->subMinute()]);
    $this->postJson("/api/v1/me/auction-transactions/$tx/no-show", [], $b1)->assertForbidden();
    $this->postJson("/api/v1/me/auction-transactions/$tx/no-show", [], $seller)->assertOk()->assertJsonPath('data.status', 'payment_failed');
    $this->postJson("/api/v1/me/auction-transactions/$tx/confirm-received", [], $b1)->assertStatus(409)->assertJsonPath('code', 'TRANSACTION_STATUS_CONFLICT');

    // Dispute: buyer only; a moderator decides for the buyer → refunded, no commission event.
    $this->postJson("/api/v1/me/auction-transactions/$ty/dispute", ['reason' => 'not_as_described', 'description' => 'Screen is cracked, not shown in photos'], $seller)->assertForbidden();
    $this->postJson("/api/v1/me/auction-transactions/$ty/dispute", ['reason' => 'not_as_described', 'description' => 'Screen is cracked, not shown in photos'], $b1)
        ->assertOk()->assertJsonPath('data.status', 'disputed')->assertJsonPath('data.dispute.status', 'open');
    $mod = bearer(adminToken('admin_moderator'));
    recordFixture('admin-auction-disputes', $this->getJson('/api/v1/admin/auction-disputes', $mod)->assertOk()->assertJsonPath('data.0.uuid', $ty)->assertJsonPath('data.0.buyer.phone', fn ($p) => $p !== null));
    $this->postJson("/api/v1/admin/auction-disputes/$ty/resolve", ['outcome' => 'buyer', 'resolution' => 'Item returned to the seller'], $mod)
        ->assertOk()->assertJsonPath('data.status', 'refunded')->assertJsonPath('data.dispute.status', 'resolved_buyer');
    $this->postJson("/api/v1/admin/auction-disputes/$ty/resolve", ['outcome' => 'seller', 'resolution' => 'Again'], $mod)->assertStatus(409);
    expect(DB::table('outbox_events')->where('event', 'auctions.transaction_completed')->count())->toBe(0);
});

it('completes handed-over sales after the confirmation window', function () {
    [, $seller] = auctionSeller();
    [, $b1] = bidder();
    $x = liveAuction($seller);
    placeBid($b1, $x, 100000)->assertCreated();
    endAuction($x);
    $tx = DB::table('auction_transactions')->value('uuid');
    $this->postJson("/api/v1/me/auction-transactions/$tx/handed-over", ['method' => 'pickup'], $seller)->assertOk();
    $this->artisan('auctions:complete-due')->assertSuccessful();
    expect(DB::table('auction_transactions')->where('uuid', $tx)->value('status'))->toBe('awaiting_fulfillment');
    DB::table('auction_transactions')->where('uuid', $tx)->update(['handed_over_at' => now()->subDays(8)]);
    $this->artisan('auctions:complete-due')->assertSuccessful();
    expect(DB::table('auction_transactions')->where('uuid', $tx)->value('status'))->toBe('completed');
});

it('starts scheduled auctions when their time comes', function () {
    [, $seller] = auctionSeller();
    $uuid = $this->postJson('/api/v1/me/auctions', auctionBody(['starts_at' => now()->addDay()->toIso8601String()]), $seller)->assertCreated()->json('data.uuid');
    $this->post("/api/v1/me/auctions/$uuid/images", ['image' => fakeJpeg()], $seller + ['Accept' => 'application/json']);
    $this->postJson("/api/v1/me/auctions/$uuid/submit", [], $seller)->assertOk();
    $this->postJson("/api/v1/admin/auctions/$uuid/approve", [], bearer(adminToken('admin_moderator')))->assertOk()->assertJsonPath('data.status', 'scheduled');
    [, $b1] = bidder();
    placeBid($b1, $uuid, 100000)->assertStatus(409)->assertJsonPath('code', 'AUCTION_CLOSED');
    $this->artisan('auctions:start-due')->assertSuccessful();
    expect(DB::table('auctions')->where('uuid', $uuid)->value('status'))->toBe('scheduled');
    DB::update("UPDATE auctions SET starts_at = now() - interval '1 minute' WHERE uuid = ?", [$uuid]);
    $this->artisan('auctions:start-due')->assertSuccessful();
    expect(DB::table('auctions')->where('uuid', $uuid)->value('status'))->toBe('live');
});

it('flags shill-bidding signals for moderators without refusing the bid', function () {
    [, $seller] = auctionSeller();
    $uuid = liveAuction($seller);
    [, $b1] = bidder(); // created just now → new_account
    placeBid($b1, $uuid, 100000)->assertCreated();
    $mod = bearer(adminToken('admin_moderator'));
    // Every test request comes from 127.0.0.1, so the bidder also shares the seller's IP.
    $flags = $this->getJson('/api/v1/admin/auction-bids/flagged', $mod)->assertOk()->assertJsonPath('data.0.auction.uuid', $uuid)->json('data.0.flags');
    expect($flags)->toContain('new_account', 'shared_ip');
    $profile = $this->getJson('/api/v1/me/seller-profile', $seller)->json('data.uuid');
    $flagged = $this->getJson('/api/v1/admin/auction-bids/flagged', $mod)->assertJsonPath('data.0.seller_profile.uuid', $profile)
        ->assertJsonPath('data.0.seller_profile.status', 'active');
    recordFixture('admin-flagged-bids', $flagged);
    // The listed profile uuid is the one the suspend action takes.
    $this->postJson("/api/v1/admin/auction-sellers/$profile/suspend", ['reason' => 'Shill bidding signals'], $mod)->assertOk();
    $this->getJson('/api/v1/admin/auction-bids/flagged', $mod)->assertJsonPath('data.0.seller_profile.status', 'suspended');
    $this->getJson("/api/v1/admin/auctions/$uuid", $mod)->assertOk()->assertJsonPath('data.bids.0.flags', $flags);
    $this->getJson('/api/v1/admin/auction-bids/flagged', $seller)->assertForbidden();
});

it('lets a moderator suspend a seller, which stops new listings', function () {
    [, $seller] = auctionSeller();
    $profile = $this->getJson('/api/v1/me/seller-profile', $seller)->json('data.uuid');
    $mod = bearer(adminToken('admin_moderator'));
    $this->postJson("/api/v1/admin/auction-sellers/$profile/suspend", ['reason' => 'Repeated no-shows'], $mod)->assertOk()->assertJsonPath('data.status', 'suspended');
    $this->postJson('/api/v1/me/auctions', auctionBody(), $seller)->assertForbidden()->assertJsonPath('code', 'SELLER_SUSPENDED');
    $this->postJson("/api/v1/admin/auction-sellers/$profile/reinstate", [], $mod)->assertOk()->assertJsonPath('data.status', 'active');
    $this->postJson('/api/v1/me/auctions', auctionBody(), $seller)->assertCreated();
    $this->getJson("/api/v1/sellers/$profile")->assertOk()->assertJsonMissingPath('data.status')->assertJsonPath('data.live_auctions', 0);
});

it('records the customer auction responses for the web and app contracts', function () {
    [, $seller] = auctionSeller();
    $uuid = liveAuction($seller, ['reserve_price' => 120000]);
    liveAuction($seller, ['title' => ['ps' => 'لرګین مېز', 'en' => 'Wooden table'], 'condition' => 'new']);
    [, $b1] = bidder();
    [, $b2] = bidder();
    placeBid($b1, $uuid, 100000)->assertCreated();
    $bid = placeBid($b2, $uuid, 105000)->assertCreated();
    $this->putJson("/api/v1/me/watchlist/auctions/$uuid", [], $b1)->assertNoContent();

    $list = $this->getJson('/api/v1/auctions', $b1)->assertOk();
    $detail = $this->getJson("/api/v1/auctions/$uuid", $b1)->assertOk();
    $history = $this->getJson("/api/v1/auctions/$uuid/bids", $b1)->assertOk();
    $myBids = $this->getJson('/api/v1/me/auction-bids', $b1)->assertOk();
    $watch = $this->getJson('/api/v1/me/watchlist/auctions', $b1)->assertOk();
    $profile = $this->getJson('/api/v1/me/seller-profile', $seller)->assertOk();
    $sellerPage = $this->getJson('/api/v1/sellers/'.$profile->json('data.uuid'))->assertOk();
    $draft = $this->postJson('/api/v1/me/auctions', auctionBody(['reserve_price' => 150000]), $seller)->assertCreated();
    $mine = $this->getJson('/api/v1/me/auctions', $seller)->assertOk();

    placeBid($b1, $uuid, 130000)->assertCreated();
    endAuction($uuid);
    $tx = $this->getJson('/api/v1/me/auction-transactions', $b1)->assertOk()->assertJsonCount(1, 'data');
    $sold = $this->getJson('/api/v1/me/auction-transactions', $seller)->assertOk();
    $noBid = placeBid($b2, $uuid, 200000)->assertStatus(409);

    recordFixture('auctions', $list->json());
    recordFixture('auction', $detail->json());
    recordFixture('auction-bids', $history->json());
    recordFixture('bid-placed', $bid->json());
    recordFixture('my-auction-bids', $myBids->json());
    recordFixture('auction-watchlist', $watch->json());
    recordFixture('seller-profile', $profile->json());
    recordFixture('seller', $sellerPage->json());
    recordFixture('my-auction', $draft->json());
    recordFixture('my-auctions', $mine->json());
    recordFixture('auction-transactions', $tx->json());
    recordFixture('auction-transactions-seller', $sold->json());
    recordFixture('auction-problem', $noBid->json());
    expect($detail->json('data.viewer.watching'))->toBeTrue();
});
