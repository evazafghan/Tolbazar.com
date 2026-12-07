<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Refund decisions (FINANCE_ENGINE.md §5): approval (a second, different approver above the
 * configured amount), payment, rejection. The journal entries are posted by Finance from the
 * outbox events; refunds.journal_entry_id stays unused (Finance keys entries by refund UUID).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE refunds
          ADD COLUMN first_approved_by bigint REFERENCES users(id) ON DELETE SET NULL,
          ADD COLUMN first_approved_at timestamptz,
          ADD COLUMN approved_at       timestamptz,
          ADD COLUMN paid_by           bigint REFERENCES users(id) ON DELETE SET NULL,
          ADD COLUMN paid_at           timestamptz,
          ADD COLUMN payment_reference varchar(120),
          ADD COLUMN rejected_by       bigint REFERENCES users(id) ON DELETE SET NULL,
          ADD COLUMN rejection_reason  varchar(500),
          ADD CONSTRAINT refunds_two_approvers CHECK (first_approved_by IS NULL OR approved_by IS NULL OR first_approved_by <> approved_by),
          ADD CONSTRAINT refunds_rejection_reason CHECK (status <> 'rejected' OR rejection_reason IS NOT NULL);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE refunds DROP CONSTRAINT refunds_rejection_reason, DROP CONSTRAINT refunds_two_approvers,
          DROP COLUMN rejection_reason, DROP COLUMN rejected_by, DROP COLUMN payment_reference, DROP COLUMN paid_at,
          DROP COLUMN paid_by, DROP COLUMN approved_at, DROP COLUMN first_approved_at, DROP COLUMN first_approved_by');
    }
};
