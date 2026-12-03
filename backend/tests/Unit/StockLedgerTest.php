<?php

use App\Modules\Inventory\Contracts\StockLedger;

// Not in the Feature suite: RefreshDatabase wraps every test in a transaction.
it('refuses stock changes outside a database transaction', function () {
    expect(fn () => app(StockLedger::class)->reserve([['offer_id' => 1, 'qty' => 1]], 'checkout', '01900000-0000-7000-8000-000000000000'))
        ->toThrow(LogicException::class, 'inside a database transaction');
});
