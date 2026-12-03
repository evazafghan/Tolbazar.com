<?php

use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Route;

/*
 * Rate limits (OTP, guest carts) key on the client IP. Behind the edge proxy and the web
 * BFF, that IP must come from X-Forwarded-For, but only when the direct peer is trusted.
 * TRUSTED_PROXIES is read at boot, so each case boots the app with its own value.
 */
function setTrustedProxies(string|false|null $value): void
{
    // env() reads $_SERVER and $_ENV before getenv(), and Dotenv fills them from .env
    // (CI's .env, copied from .env.example, has an empty TRUSTED_PROXIES=), so set all three.
    // The cached repository remembers what it loaded from .env and would overwrite the value
    // on the next boot; enablePutenv() (already the default) discards that cache.
    Env::enablePutenv();
    if ($value === null || $value === false) {
        putenv('TRUSTED_PROXIES');
        unset($_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']);
    } else {
        putenv("TRUSTED_PROXIES={$value}");
        $_SERVER['TRUSTED_PROXIES'] = $_ENV['TRUSTED_PROXIES'] = $value;
    }
}

function clientIpWith(?string $trusted, array $server): string
{
    $previous = $_SERVER['TRUSTED_PROXIES'] ?? $_ENV['TRUSTED_PROXIES'] ?? getenv('TRUSTED_PROXIES');
    setTrustedProxies($trusted);
    try {
        test()->refreshApplication();
        Route::get('/__test/ip', fn (Request $r) => response()->json(['ip' => $r->ip()]));

        return test()->call('GET', '/__test/ip', server: $server + ['REMOTE_ADDR' => '10.0.0.5'])->json('ip');
    } finally {
        setTrustedProxies($previous);
    }
}

it('ignores X-Forwarded-For unless the peer is a trusted proxy', function () {
    expect(clientIpWith(null, ['HTTP_X_FORWARDED_FOR' => '203.0.113.9']))->toBe('10.0.0.5')
        ->and(clientIpWith('10.9.0.0/16', ['HTTP_X_FORWARDED_FOR' => '203.0.113.9']))->toBe('10.0.0.5');
});

it('takes the client IP from a trusted proxy and resists spoofed entries', function () {
    expect(clientIpWith('10.0.0.0/24', ['HTTP_X_FORWARDED_FOR' => '203.0.113.9']))->toBe('203.0.113.9')
        // A client-supplied value is left of the real address added by the edge proxy.
        ->and(clientIpWith('10.0.0.0/24', ['HTTP_X_FORWARDED_FOR' => '1.2.3.4, 203.0.113.9']))->toBe('203.0.113.9')
        // Edge (10.0.0.7) -> BFF (10.0.0.5) -> API: both hops trusted.
        ->and(clientIpWith('10.0.0.0/24', ['HTTP_X_FORWARDED_FOR' => '203.0.113.9, 10.0.0.7']))->toBe('203.0.113.9');
});
