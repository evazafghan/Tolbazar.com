<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Phase 12 (RATING_SYSTEM.md §A4): Bayesian rating score for ordering; written by the Ratings module via StoreRatings.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE stores ADD COLUMN rating_score numeric(3,2) CHECK (rating_score BETWEEN 1 AND 5);
        ALTER TABLE stores ADD CONSTRAINT stores_rating_avg_range CHECK (rating_avg BETWEEN 1 AND 5);
        ALTER TABLE stores ADD CONSTRAINT stores_rating_count_nonneg CHECK (rating_count >= 0);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE stores DROP CONSTRAINT IF EXISTS stores_rating_count_nonneg, DROP CONSTRAINT IF EXISTS stores_rating_avg_range, DROP COLUMN IF EXISTS rating_score');
    }
};
