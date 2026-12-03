<?php

namespace App\Modules\Shared\Outbox;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Runs a consumer's handler at most once per (consumer, event id).
 * The processed_events marker and the handler's writes commit together.
 */
final class IdempotentConsumer
{
    /** @return bool true when the handler ran, false when the event was already processed */
    public static function once(string $consumer, OutboxMessage $message, Closure $handler): bool
    {
        return DB::transaction(function () use ($consumer, $message, $handler) {
            $inserted = DB::affectingStatement(
                'INSERT INTO processed_events (consumer, event_id) VALUES (?, ?) ON CONFLICT DO NOTHING',
                [$consumer, $message->id]
            );
            if ($inserted === 0) {
                return false;
            }
            $handler($message);

            return true;
        });
    }
}
