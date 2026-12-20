<?php

use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Outbox\IdempotentConsumer;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Shared\Outbox\OutboxDispatcher;
use App\Modules\Shared\Outbox\OutboxMessage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

it('delivers outbox events to consumers exactly once even when re-delivered', function () {
    $calls = 0;
    Event::listen('outbox.test.thing_happened', function (OutboxMessage $m) use (&$calls) {
        IdempotentConsumer::once('test-consumer', $m, function () use (&$calls) {
            $calls++;
        });
    });

    $id = DB::transaction(fn () => Outbox::record('test.thing_happened', 'thing', 'abc', ['x' => 1]));
    expect(app(OutboxDispatcher::class)->dispatchPending())->toBe(['dispatched' => 1, 'failed' => 0]);
    expect(DB::table('outbox_events')->where('id', $id)->value('dispatched_at'))->not->toBeNull();

    // Simulate at-least-once re-delivery
    DB::table('outbox_events')->where('id', $id)->update(['dispatched_at' => null]);
    app(OutboxDispatcher::class)->dispatchPending();

    expect($calls)->toBe(1)
        ->and(DB::table('processed_events')->where('consumer', 'test-consumer')->count())->toBe(1);
});

it('retries a failing consumer and marks the event failed after max attempts', function () {
    config(['tolbazar.outbox.max_attempts' => 2]);
    Event::listen('outbox.test.boom', fn () => throw new RuntimeException('consumer down'));
    $id = DB::transaction(fn () => Outbox::record('test.boom', 'thing', '1'));

    app(OutboxDispatcher::class)->dispatchPending();
    $row = DB::table('outbox_events')->where('id', $id)->first();
    expect($row->attempts)->toBe(1)->and($row->failed_at)->toBeNull()->and($row->last_error)->toContain('consumer down');

    app(OutboxDispatcher::class)->dispatchPending();
    expect(DB::table('outbox_events')->where('id', $id)->value('failed_at'))->not->toBeNull();
});

it('keeps the audit log append-only and redacts secrets', function () {
    Audit::record('test.action', after: ['password' => 'p', 'nested' => ['token' => 't'], 'ok' => 1]);
    $row = DB::table('audit_logs')->where('action', 'test.action')->sole();
    expect(json_decode($row->after, true))->toEqual(['password' => '[redacted]', 'nested' => ['token' => '[redacted]'], 'ok' => 1]);

    // each attempt in a savepoint, because the failed statement aborts the transaction
    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('action', 'test.action')->update(['action' => 'tampered'])))
        ->toThrow(QueryException::class, 'append-only');
    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('action', 'test.action')->delete()))
        ->toThrow(QueryException::class, 'append-only');
});

it('routes audit rows into monthly partitions', function () {
    $this->artisan('audit:partitions')->assertSuccessful();
    Audit::record('test.partitioned');
    $table = DB::selectOne("SELECT tableoid::regclass::text AS t FROM audit_logs WHERE action = 'test.partitioned'")->t;
    expect($table)->toBe('audit_logs_'.now('UTC')->format('Y_m'));
});

it('renders unknown routes and server errors as problem+json without leaking details', function () {
    $this->getJson('/api/v1/does-not-exist')->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND')
        ->assertHeader('Content-Type', 'application/problem+json');
    $this->deleteJson('/api/v1/geo/provinces')->assertStatus(405)->assertJsonPath('code', 'METHOD_NOT_ALLOWED');

    config(['app.debug' => false]);
    Route::get('api/v1/_boom', fn () => throw new RuntimeException('secret internals'));
    $res = $this->getJson('/api/v1/_boom')->assertStatus(500)->assertJsonPath('code', 'SERVER_ERROR');
    expect($res->getContent())->not->toContain('secret internals');
});

it('returns a request id header that matches the problem trace_id', function () {
    $res = $this->getJson('/api/v1/me');
    expect($res->headers->get('X-Request-Id'))->toBe($res->json('trace_id'));
});

it('reuses the edge proxy request id (UUID or nginx 32-hex) and replaces anything else', function () {
    $nginx = 'aB34f0c9e1d2a3b4c5d6e7f8091a2b3c';
    $res = $this->getJson('/api/v1/me', ['X-Request-Id' => $nginx]);
    expect($res->headers->get('X-Request-Id'))->toBe(strtolower($nginx))
        ->and($res->json('trace_id'))->toBe(strtolower($nginx));

    $uuid = '0193e8a1-7c2b-7d4e-9f00-123456789abc';
    expect($this->getJson('/api/v1/me', ['X-Request-Id' => $uuid])->headers->get('X-Request-Id'))->toBe($uuid);

    foreach (["evil\r\nInjected: 1", str_repeat('a', 33), 'not-an-id', '<script>'] as $bad) {
        $id = $this->getJson('/api/v1/me', ['X-Request-Id' => $bad])->headers->get('X-Request-Id');
        expect($id)->not->toBe($bad)->and(Str::isUuid($id))->toBeTrue();
    }
});
