<?php

use App\Modules\Identity\Http\Middleware\EnsureActiveUser;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Errors\ProblemRenderer;
use App\Modules\Shared\Http\Middleware\AssignRequestId;
use App\Modules\Shared\Http\Middleware\SetLocale;
use App\Modules\Shared\Idempotency\Idempotent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);
        // Behind the edge nginx and the web apps' BFF, the client IP (used by rate limits and
        // audit) is taken from X-Forwarded-For only when the direct peer is listed in
        // TRUSTED_PROXIES (comma-separated IPs/CIDRs of the edge proxy and web containers).
        // Empty = trust no one, so a client cannot spoof its IP by sending the header.
        $trusted = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
        $middleware->trustProxies(
            at: $trusted,
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT,
        );
        $middleware->api(prepend: [SetLocale::class]);
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'permission' => PermissionMiddleware::class,
            'idempotent' => Idempotent::class,
        ]);
        $middleware->group('authenticated', ['auth:sanctum', EnsureActiveUser::class]);
        // Stateless API: never redirect unauthenticated requests to a login page.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withSchedule(function ($schedule): void {
        $schedule->command('outbox:dispatch')->everyMinute()->withoutOverlapping();
        $schedule->command('inventory:expire-reservations')->everyMinute()->withoutOverlapping();
        $schedule->command('search:refresh-discounts')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('cart:prune-guests')->daily();
        $schedule->command('idempotency:prune')->hourly();
        $schedule->command('orders:expire-unaccepted')->everyMinute()->withoutOverlapping();
        $schedule->command('orders:complete-due')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('delivery:dispatch')->everyTenSeconds()->withoutOverlapping();
        $schedule->command('delivery:prune-locations')->dailyAt('02:30');
        $schedule->command('auctions:start-due')->everyMinute()->withoutOverlapping();
        $schedule->command('auctions:close-due')->everyMinute()->withoutOverlapping();
        $schedule->command('auctions:complete-due')->hourly()->withoutOverlapping();
        $schedule->command('stars:release-pending')->hourly()->withoutOverlapping();
        $schedule->command('stars:expire')->dailyAt('00:20')->timezone('Asia/Kabul')->withoutOverlapping();
        $schedule->command('stars:reconcile')->dailyAt('01:40')->timezone('Asia/Kabul');
        // Ratings (Phase 12): rebuild every rating aggregate from scratch, so a lost recompute job heals.
        $schedule->command('ratings:recompute')->dailyAt('02:10')->timezone('Asia/Kabul')->withoutOverlapping();
        $schedule->command('finance:reconcile')->dailyAt('01:15')->timezone('Asia/Kabul');
        // audit:partitions needs DDL rights (tolbazar_owner), so it runs in the deploy
        // migration step, not in the scheduler (which uses the DML-only tolbazar_app role).
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return app(ProblemRenderer::class)->render($e, $request);
            }
        });
        $exceptions->dontReport([ProblemException::class]);
    })->create();
