<?php

namespace App\Modules\Shared\Outbox;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Publishes pending outbox rows to in-process listeners ("outbox.<event>").
 *
 * Delivery is at-least-once: a crash after a listener ran but before the row is marked
 * dispatched causes a re-delivery, so consumers must use {@see IdempotentConsumer}.
 * Rows are claimed with FOR UPDATE SKIP LOCKED, so several workers can run safely.
 */
final class OutboxDispatcher
{
    public function __construct(private readonly Dispatcher $events) {}

    /** @return array{dispatched:int, failed:int} */
    public function dispatchPending(?int $limit = null): array
    {
        $limit ??= (int) config('tolbazar.outbox.batch_size', 100);
        $maxAttempts = (int) config('tolbazar.outbox.max_attempts', 10);
        $result = ['dispatched' => 0, 'failed' => 0];

        for ($i = 0; $i < $limit; $i++) {
            $done = DB::transaction(function () use ($maxAttempts, &$result) {
                $row = DB::selectOne(
                    'SELECT * FROM outbox_events
                      WHERE dispatched_at IS NULL AND failed_at IS NULL
                      ORDER BY created_at, id
                      LIMIT 1 FOR UPDATE SKIP LOCKED'
                );
                if ($row === null) {
                    return true;
                }

                $message = new OutboxMessage(
                    $row->id, $row->event, $row->aggregate_type, $row->aggregate_id,
                    json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR), (string) $row->created_at,
                );

                try {
                    // Each consumer runs in a savepoint so one failing consumer
                    // does not roll back another consumer's processed_events row.
                    DB::transaction(fn () => $this->events->dispatch('outbox.'.$row->event, [$message]));
                    DB::update('UPDATE outbox_events SET dispatched_at = now(), attempts = attempts + 1, last_error = NULL WHERE id = ?', [$row->id]);
                    $result['dispatched']++;
                } catch (Throwable $e) {
                    $attempts = $row->attempts + 1;
                    DB::update(
                        'UPDATE outbox_events SET attempts = ?, last_error = ?, failed_at = CASE WHEN ? >= ? THEN now() END WHERE id = ?',
                        [$attempts, mb_substr($e::class.': '.$e->getMessage(), 0, 2000), $attempts, $maxAttempts, $row->id]
                    );
                    Log::warning('Outbox delivery failed', ['event_id' => $row->id, 'event' => $row->event, 'attempts' => $attempts, 'error' => $e->getMessage()]);
                    $result['failed']++;

                    // Stop this run so a failing row isn't retried in a tight loop;
                    // the next scheduled run retries it.
                    return true;
                }

                return false;
            });

            if ($done) {
                break;
            }
        }

        return $result;
    }
}
