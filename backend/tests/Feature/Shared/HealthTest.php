<?php

use Illuminate\Support\Facades\Redis;

it('is ready when the database and Redis answer', function () {
    $this->getJson('/api/v1/health')->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'redis' => 'ok']])
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('answers 503 without the reason when a dependency is down', function () {
    Redis::shouldReceive('connection')->andThrow(new RuntimeException('Connection refused to 10.0.0.5:6379'));

    $res = $this->getJson('/api/v1/health')->assertStatus(503)
        ->assertExactJson(['status' => 'fail', 'checks' => ['database' => 'ok', 'redis' => 'fail']]);
    expect($res->getContent())->not->toContain('10.0.0.5');
});

it('needs no sign-in', function () {
    $this->getJson('/api/v1/health', ['Authorization' => 'Bearer not-a-token'])->assertOk();
});
