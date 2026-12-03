<?php

use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Shared\Sms\SmsManager;

it('refuses non-delivering SMS drivers in production', function (string $driver) {
    config(['tolbazar.sms.driver' => $driver]);
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => SmsManager::make(app()))->toThrow(RuntimeException::class, 'refused in production');
})->with(['log', 'array']);

it('fails loudly for an unimplemented provider', function () {
    config(['tolbazar.sms.driver' => 'roshan']);
    expect(fn () => SmsManager::make(app()))->toThrow(RuntimeException::class, 'not implemented');
});

it('refuses to record outbox events outside a database transaction', function () {
    Outbox::record('test.x', 'thing', '1');
})->throws(LogicException::class, 'inside a database transaction');
