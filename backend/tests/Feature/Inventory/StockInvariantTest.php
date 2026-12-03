<?php

use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Stock invariants (Phase 5 exit criterion). Enforced by the database, not only by PHP:
 *   on_hand >= 0, reserved >= 0, reserved <= on_hand,
 *   on_hand == sum(inventory_movements.qty) because on_hand changes only via movements,
 *   inventory_movements is append-only.
 */

beforeEach(function () {
    [$b] = makeBusiness('approved');
    $this->offer = makeOffer(makeStore($b), makeProduct($b), stock: 5);
    $this->ledger = app(StockLedger::class);
});

function inv($offer): Inventory
{
    return Inventory::query()->findOrFail($offer->id);
}

function assertInvariants($offer): void
{
    $i = inv($offer);
    $sum = (int) DB::table('inventory_movements')->where('store_product_id', $offer->id)->sum('qty');
    $active = (int) DB::table('stock_reservations')->where('store_product_id', $offer->id)->where('status', 'active')->sum('qty');
    expect($i->on_hand)->toBe($sum)->toBeGreaterThanOrEqual(0)
        ->and($i->reserved)->toBe($active)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual($i->on_hand);
}

/** Runs $fn in a savepoint and returns the SQLSTATE it failed with (null on success). */
function sqlState(Closure $fn): ?string
{
    try {
        DB::transaction($fn);
    } catch (QueryException $e) {
        return $e->getCode();
    }

    return null;
}

it('blocks direct writes to on_hand, negative stock and reserved above on_hand at the database level', function () {
    $id = $this->offer->id;
    expect(sqlState(fn () => DB::table('inventories')->where('store_product_id', $id)->update(['on_hand' => 100])))->toBe('42501')
        ->and(sqlState(fn () => DB::table('inventories')->where('store_product_id', $id)->update(['reserved' => 6])))->toBe('23514')
        ->and(sqlState(fn () => DB::table('inventories')->where('store_product_id', $id)->update(['reserved' => -1])))->toBe('23514')
        ->and(sqlState(fn () => DB::table('inventory_movements')->insert(['store_product_id' => $id, 'type' => 'adjust', 'qty' => -6])))->toBe('23514')
        ->and(sqlState(fn () => DB::table('inventory_movements')->insert(['store_product_id' => $id, 'type' => 'sale', 'qty' => 2])))->toBe('23514')
        ->and(sqlState(fn () => DB::table('inventory_movements')->insert(['store_product_id' => $id, 'type' => 'receive', 'qty' => -2])))->toBe('23514');
    assertInvariants($this->offer);
    expect(inv($this->offer)->on_hand)->toBe(5);
});

it('keeps the movement ledger append-only', function () {
    expect(sqlState(fn () => DB::table('inventory_movements')->update(['qty' => 50])))->toBe('42501')
        ->and(sqlState(fn () => DB::table('inventory_movements')->delete()))->toBe('42501');
});

it('records on_hand_after from the database and bumps the version', function () {
    $v = inv($this->offer)->version;
    DB::transaction(fn () => app(StockService::class)->move($this->offer, 'receive', 3, null, 'delivery'));
    $last = DB::table('inventory_movements')->where('store_product_id', $this->offer->id)->orderByDesc('id')->first();
    expect($last->on_hand_after)->toBe(8)->and(inv($this->offer)->version)->toBe($v + 1);
});

it('reserves, commits and releases stock', function () {
    $ref = (string) Str::uuid7();
    [$r1, $r2] = DB::transaction(fn () => $this->ledger->reserve([
        ['offer_id' => $this->offer->id, 'qty' => 2], ['offer_id' => $this->offer->id, 'qty' => 1],
    ], 'checkout', $ref));
    expect(inv($this->offer)->reserved)->toBe(3);

    // Only 2 left to reserve.
    expect(fn () => DB::transaction(fn () => $this->ledger->reserve([['offer_id' => $this->offer->id, 'qty' => 3]], 'checkout', $ref)))
        ->toThrow(fn (ProblemException $e) => expect($e->errorCode)->toBe('INSUFFICIENT_STOCK')->and($e->extra['available'])->toBe(2));

    DB::transaction(fn () => $this->ledger->commit($r1));
    DB::transaction(fn () => $this->ledger->commit($r1)); // idempotent
    expect(inv($this->offer))->on_hand->toBe(3)->reserved->toBe(1);

    DB::transaction(fn () => $this->ledger->release($r2));
    DB::transaction(fn () => $this->ledger->release($r2)); // idempotent
    expect(inv($this->offer))->on_hand->toBe(3)->reserved->toBe(0);
    expect(fn () => DB::transaction(fn () => $this->ledger->commit($r2)))
        ->toThrow(fn (ProblemException $e) => expect($e->errorCode)->toBe('RESERVATION_NOT_ACTIVE'));
    assertInvariants($this->offer);
});

it('reserves all lines or none', function () {
    [$b] = makeBusiness('approved');
    $other = makeOffer(makeStore($b), makeProduct($b), stock: 1);
    expect(fn () => DB::transaction(fn () => $this->ledger->reserve([
        ['offer_id' => $this->offer->id, 'qty' => 2], ['offer_id' => $other->id, 'qty' => 2],
    ], 'checkout', (string) Str::uuid7())))->toThrow(ProblemException::class);
    expect(inv($this->offer)->reserved)->toBe(0)->and(inv($other)->reserved)->toBe(0)
        ->and(StockReservation::query()->count())->toBe(0);
});

it('expires overdue reservations and gives the stock back', function () {
    DB::transaction(fn () => $this->ledger->reserve([['offer_id' => $this->offer->id, 'qty' => 4]], 'checkout', (string) Str::uuid7(), now()->subMinute()));
    DB::transaction(fn () => $this->ledger->reserve([['offer_id' => $this->offer->id, 'qty' => 1]], 'checkout', (string) Str::uuid7(), now()->addMinutes(10)));

    $this->artisan('inventory:expire-reservations')->assertSuccessful();
    expect(inv($this->offer)->reserved)->toBe(1)
        ->and(StockReservation::query()->where('status', 'expired')->count())->toBe(1);
    assertInvariants($this->offer);
});

it('cannot adjust stock below what is reserved', function () {
    DB::transaction(fn () => $this->ledger->reserve([['offer_id' => $this->offer->id, 'qty' => 4]], 'checkout', (string) Str::uuid7()));
    expect(fn () => DB::transaction(fn () => app(StockService::class)->setOnHand($this->offer, 3, null, 'count')))
        ->toThrow(fn (ProblemException $e) => expect($e->errorCode)->toBe('STOCK_BELOW_RESERVED'));
    expect(fn () => DB::transaction(fn () => app(StockService::class)->move($this->offer, 'damage', -9, null)))
        ->toThrow(fn (ProblemException $e) => expect($e->errorCode)->toBe('STOCK_NEGATIVE'));
    assertInvariants($this->offer);
});

it('holds every invariant across a random sequence of stock operations', function () {
    mt_srand(20261203);
    $service = app(StockService::class);
    $active = [];
    for ($i = 0; $i < 300; $i++) {
        $op = mt_rand(0, 5);
        try {
            DB::transaction(function () use ($op, $service, &$active) {
                match ($op) {
                    0 => $service->move($this->offer, 'receive', mt_rand(1, 5), null),
                    1 => $service->move($this->offer, 'adjust', mt_rand(-6, 6) ?: 1, null),
                    2 => $active[] = $this->ledger->reserve([['offer_id' => $this->offer->id, 'qty' => mt_rand(1, 4)]], 'checkout', (string) Str::uuid7())[0],
                    3 => $active ? $this->ledger->commit(array_splice($active, mt_rand(0, count($active) - 1), 1)[0]) : null,
                    4 => $active ? $this->ledger->release(array_splice($active, mt_rand(0, count($active) - 1), 1)[0]) : null,
                    5 => $service->setOnHand($this->offer, mt_rand(0, 20), null, 'count'),
                };
            });
        } catch (ProblemException $e) {
            expect($e->errorCode)->toBeIn(['INSUFFICIENT_STOCK', 'STOCK_NEGATIVE', 'STOCK_BELOW_RESERVED']);
        }
        assertInvariants($this->offer);
    }
});
