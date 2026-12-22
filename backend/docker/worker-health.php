<?php

// Health check for the queue worker and the scheduler (no HTTP port to probe): the process is PID 1, so
// the container stops if it dies; this checks the one thing both need to do any work, Redis (queues,
// scheduler locks). Exit 0 = healthy. Never prints settings.
try {
    $redis = new Redis;
    $redis->connect((string) getenv('REDIS_HOST'), (int) (getenv('REDIS_PORT') ?: 6379), 2.0);
    $password = (string) getenv('REDIS_PASSWORD');
    if ($password !== '') {
        $redis->auth($password);
    }
    exit($redis->ping() ? 0 : 1);
} catch (Throwable) {
    exit(1);
}
