<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Commission snapshot per item (FINANCE_ENGINE.md §4): the rule and basis points that applied
 * when the order was placed. Written once with the item (order_items is append-only).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE order_items
          ADD COLUMN commission_bps     integer NOT NULL DEFAULT 0 CHECK (commission_bps BETWEEN 0 AND 10000),
          ADD COLUMN commission_rule_id bigint;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE order_items DROP COLUMN commission_rule_id, DROP COLUMN commission_bps');
    }
};
