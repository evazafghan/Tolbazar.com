<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Couriers (platform and vendor drivers) move delivery orders to out_for_delivery / delivered (Phase 8). */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE order_status_history DROP CONSTRAINT order_status_history_actor_type_check;
        ALTER TABLE order_status_history ADD CONSTRAINT order_status_history_actor_type_check
          CHECK (actor_type IN ('customer','vendor','admin','system','driver'));
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE order_status_history DROP CONSTRAINT order_status_history_actor_type_check;
        ALTER TABLE order_status_history ADD CONSTRAINT order_status_history_actor_type_check
          CHECK (actor_type IN ('customer','vendor','admin','system'));
        SQL);
    }
};
