<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A checkout quote may carry one Stars coupon (STARS_ENGINE.md §5). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE checkout_sessions ADD COLUMN coupon_uuid uuid');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE checkout_sessions DROP COLUMN IF EXISTS coupon_uuid');
    }
};
