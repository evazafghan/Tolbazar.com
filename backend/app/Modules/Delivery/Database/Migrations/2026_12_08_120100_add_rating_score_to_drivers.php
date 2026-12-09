<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Phase 12 (RATING_SYSTEM.md §A4): Bayesian rating score; dispatch orders by it instead of the raw average.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE drivers ADD COLUMN rating_score numeric(3,2) CHECK (rating_score BETWEEN 1 AND 5);
        ALTER TABLE vendor_drivers ADD COLUMN rating_score numeric(3,2) CHECK (rating_score BETWEEN 1 AND 5);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE drivers DROP COLUMN IF EXISTS rating_score; ALTER TABLE vendor_drivers DROP COLUMN IF EXISTS rating_score');
    }
};
