<?php

use App\Modules\Identity\Services\PhoneNumber;

it('normalizes valid Afghan mobiles', function (string $in) {
    expect(PhoneNumber::normalize($in))->toBe('+93791234567');
})->with(['+93791234567', '0791234567', '791234567', '0093791234567', '93791234567', '079-123-4567', '(079) 123 4567', '۰۷۹۱۲۳۴۵۶۷', "\u{200E}+93791234567"]);

it('rejects everything else', function (?string $in) {
    expect(PhoneNumber::normalize($in))->toBeNull();
})->with([null, '', '+92791234567', '0201234567', '07912345', '079123456789', '+93 79 123 456a', '+9379123456']);
