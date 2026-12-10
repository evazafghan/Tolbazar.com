<?php

namespace App\Modules\Ratings\Services;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/** Queued after the rating change commits (RATING_SYSTEM.md §A4). */
final class RecomputeAggregate implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public readonly string $subjectType, public readonly int $subjectId)
    {
        $this->afterCommit();
    }

    public function handle(Aggregates $aggregates): void
    {
        $aggregates->recompute($this->subjectType, $this->subjectId);
    }
}
