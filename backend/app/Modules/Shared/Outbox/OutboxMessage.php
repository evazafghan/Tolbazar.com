<?php

namespace App\Modules\Shared\Outbox;

/** What consumers receive. Listen with Event::listen('outbox.<event>', ...). */
final readonly class OutboxMessage
{
    public function __construct(
        public string $id,
        public string $event,
        public string $aggregateType,
        public string $aggregateId,
        public array $payload,
        public string $occurredAt,
    ) {}
}
