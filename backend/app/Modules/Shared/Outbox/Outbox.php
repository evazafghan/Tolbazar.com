<?php

namespace App\Modules\Shared\Outbox;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Records integration events in the same database transaction as the state change,
 * so an event exists if and only if the change was committed.
 */
final class Outbox
{
    public static function record(string $event, string $aggregateType, string $aggregateId, array $payload = []): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Outbox::record() must be called inside a database transaction.');
        }
        if (! preg_match('/^[a-z_]+\.[a-z_.]+$/', $event)) {
            throw new LogicException("Invalid outbox event name [$event]; use module.event_name.");
        }

        $id = (string) Str::uuid7();
        DB::table('outbox_events')->insert([
            'id' => $id,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'event' => $event,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
        ]);

        return $id;
    }
}
