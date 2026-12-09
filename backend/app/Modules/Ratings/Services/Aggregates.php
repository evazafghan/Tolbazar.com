<?php

namespace App\Modules\Ratings\Services;

use App\Modules\Delivery\Contracts\DriverRatings;
use App\Modules\Vendor\Contracts\StoreRatings;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes a subject's average, count and Bayesian score from published ratings (RATING_SYSTEM.md §A4) and stores
 * them through the owner module. Always from scratch, so running it twice or late is harmless.
 */
final class Aggregates
{
    public function __construct(private readonly StoreRatings $stores, private readonly DriverRatings $drivers) {}

    public function recompute(string $subjectType, int $subjectId): void
    {
        $row = DB::selectOne(
            "SELECT count(*) AS n, coalesce(sum(overall), 0) AS total FROM ratings
              WHERE subject_type = ? AND subject_id = ? AND status = 'published'",
            [$subjectType, $subjectId],
        );
        $n = (int) $row->n;
        $average = $n > 0 ? round($row->total / $n, 2) : null;
        $score = $n > 0 ? round($this->bayesian((int) $row->total, $n, $this->mean($subjectType)), 2) : null;

        match ($subjectType) {
            'store' => $this->stores->recordAggregate($subjectId, $average, $n, $score),
            'driver', 'vendor_driver' => $this->drivers->recordAggregate($subjectType, $subjectId, $average, $n, $score),
            default => null,
        };
    }

    /** Every subject that has ratings (nightly `ratings:recompute`). */
    public function recomputeAll(): int
    {
        $subjects = DB::table('ratings')->select('subject_type', 'subject_id')->distinct()->get();
        foreach ($subjects as $s) {
            $this->recompute($s->subject_type, (int) $s->subject_id);
        }

        return $subjects->count();
    }

    /** (C·m + Σ) / (C + n): a few ratings move the score little, many move it to their average. */
    public function bayesian(int $total, int $n, float $mean): float
    {
        $c = (int) config('tolbazar.ratings.prior_weight');

        return ($c * $mean + $total) / ($c + $n);
    }

    private function mean(string $subjectType): float
    {
        $m = DB::table('ratings')->where('subject_type', $subjectType)->where('status', 'published')->avg('overall');

        return $m !== null ? (float) $m : (float) config('tolbazar.ratings.prior_mean');
    }
}
