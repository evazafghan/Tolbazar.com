<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Shared guard for append-only tables (audit_logs, ledger, bids, Stars, histories).
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE FUNCTION forbid_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN
          RAISE EXCEPTION '% is append-only (% blocked)', TG_TABLE_NAME, TG_OP
            USING ERRCODE = 'insufficient_privilege';
        END $$;

        -- Audit trail: append-only, partitioned by month.
        CREATE TABLE audit_logs (
          id          bigint GENERATED ALWAYS AS IDENTITY,
          actor_id    bigint,
          actor_role  text,
          action      text NOT NULL,
          subject_type text,
          subject_id  bigint,
          before      jsonb,
          after       jsonb,
          ip          inet,
          user_agent  text,
          request_id  uuid,
          created_at  timestamptz NOT NULL DEFAULT now(),
          PRIMARY KEY (id, created_at)
        ) PARTITION BY RANGE (created_at);
        CREATE TABLE audit_logs_default PARTITION OF audit_logs DEFAULT;
        CREATE INDEX audit_logs_actor_idx   ON audit_logs (actor_id, created_at);
        CREATE INDEX audit_logs_subject_idx ON audit_logs (subject_type, subject_id, created_at);
        CREATE INDEX audit_logs_action_idx  ON audit_logs (action, created_at);
        CREATE TRIGGER audit_logs_append_only BEFORE UPDATE OR DELETE ON audit_logs
          FOR EACH ROW EXECUTE FUNCTION forbid_mutation();

        -- Transactional outbox: written in the same transaction as the state change.
        CREATE TABLE outbox_events (
          id             uuid PRIMARY KEY,
          aggregate_type text NOT NULL,
          aggregate_id   text NOT NULL,
          event          text NOT NULL,
          payload        jsonb NOT NULL DEFAULT '{}'::jsonb,
          created_at     timestamptz NOT NULL DEFAULT now(),
          dispatched_at  timestamptz,
          attempts       integer NOT NULL DEFAULT 0,
          last_error     text,
          failed_at      timestamptz
        );
        CREATE INDEX outbox_events_pending_idx ON outbox_events (created_at)
          WHERE dispatched_at IS NULL AND failed_at IS NULL;
        CREATE INDEX outbox_events_aggregate_idx ON outbox_events (aggregate_type, aggregate_id);

        -- Consumer idempotency: a consumer handles each event at most once.
        CREATE TABLE processed_events (
          consumer     text NOT NULL,
          event_id     uuid NOT NULL,
          processed_at timestamptz NOT NULL DEFAULT now(),
          PRIMARY KEY (consumer, event_id)
        );
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS processed_events, outbox_events, audit_logs CASCADE; DROP FUNCTION IF EXISTS forbid_mutation();');
    }
};
