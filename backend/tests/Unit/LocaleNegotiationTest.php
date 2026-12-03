<?php

use App\Modules\Shared\Http\Middleware\SetLocale;

it('negotiates supported locales from Accept-Language', function (?string $header, string $expected) {
    expect(SetLocale::negotiate($header))->toBe($expected);
})->with([
    [null, 'ps-AF'],
    ['', 'ps-AF'],
    ['de-DE', 'ps-AF'],
    ['fa-AF', 'fa-AF'],
    ['fa-IR,fa;q=0.9', 'fa-AF'],
    ['prs', 'fa-AF'],
    ['en-US,en;q=0.9', 'en'],
    ['de;q=1, en;q=0.5, ps;q=0.8', 'ps-AF'],
    ['*', 'ps-AF'],
]);
