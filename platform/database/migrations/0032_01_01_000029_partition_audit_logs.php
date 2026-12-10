<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// A-13 (AUDIT N12): audit_logs is range-partitioned by month on occurred_at (AGENTS.md and the
// README already claimed it; until now it was a plain table with a "use pg_partman" comment).
//
// Existing data is preserved: the plain table is renamed, the partitioned table is created, every
// row is copied with its original id, the row counts are compared INSIDE the migration
// transaction and only then the old table is dropped (a mismatch raises and rolls everything back).
//
// Append-only guarantees carry over: the row trigger on the parent is cloned onto every partition,
// each partition gets its own BEFORE TRUNCATE trigger, the app roles keep only SELECT/INSERT on the
// parent and NO privileges on partitions (INSERT through the parent needs none; direct access to a
// partition would bypass the parent's RLS policies).
//
// New months: ensure_audit_log_partition(date) (SECURITY DEFINER, so the scheduler can run it as
// the unprivileged app role without DDL rights) is called by `php artisan audit:partitions`. A
// DEFAULT partition catches rows of a month nobody created yet, so an audit write never fails;
// deploy:check turns red when the default partition is not empty or next month is missing.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        -- 1. The function that creates one monthly partition (idempotent, definer privileges).
        CREATE OR REPLACE FUNCTION ensure_audit_log_partition(p_month date) RETURNS text
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
            AS $fn$
        DECLARE
            v_start date := date_trunc('month', p_month)::date;
            v_end   date := (date_trunc('month', p_month) + interval '1 month')::date;
            v_name  text := 'audit_logs_p' || to_char(date_trunc('month', p_month), 'YYYYMM');
            v_role  text;
        BEGIN
            IF p_month < date '2000-01-01' OR p_month > date '2100-01-01' THEN
                RAISE EXCEPTION 'audit partition month out of range: %', p_month;
            END IF;
            IF to_regclass('public.' || quote_ident(v_name)) IS NOT NULL THEN
                RETURN v_name;
            END IF;

            EXECUTE format('CREATE TABLE public.%I PARTITION OF public.audit_logs FOR VALUES FROM (%L) TO (%L)', v_name, v_start, v_end);
            EXECUTE format('REVOKE ALL ON public.%I FROM PUBLIC', v_name);
            FOREACH v_role IN ARRAY ARRAY['veterinar_app', 'veterinar_system'] LOOP
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = v_role) THEN
                    EXECUTE format('REVOKE ALL ON public.%I FROM %I', v_name, v_role);
                END IF;
            END LOOP;
            EXECUTE format('CREATE TRIGGER %I BEFORE TRUNCATE ON public.%I FOR EACH STATEMENT EXECUTE FUNCTION prevent_append_only_mutation()', v_name || '_no_truncate', v_name);

            RETURN v_name;
        END
        $fn$;

        -- 2. Move the old table out of the way (indexes are global names, so they are renamed too).
        ALTER TABLE audit_logs RENAME TO audit_logs_unpartitioned;
        ALTER TABLE audit_logs_unpartitioned RENAME CONSTRAINT audit_logs_pkey TO audit_logs_unpartitioned_pkey;
        DO $do$
        DECLARE r record;
        BEGIN
            FOR r IN SELECT indexname FROM pg_indexes WHERE schemaname = 'public' AND tablename = 'audit_logs_unpartitioned' AND indexname LIKE 'audit_logs\_%' AND indexname <> 'audit_logs_unpartitioned_pkey' LOOP
                EXECUTE format('ALTER INDEX public.%I RENAME TO %I', r.indexname, 'unpartitioned_' || r.indexname);
            END LOOP;
        END
        $do$;

        -- 3. The partitioned table (same columns and defaults; the primary key must contain the key).
        CREATE TABLE audit_logs (LIKE audit_logs_unpartitioned INCLUDING DEFAULTS) PARTITION BY RANGE (occurred_at);
        ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id, occurred_at);
        ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE;
        ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL;
        CREATE INDEX audit_logs_organization_id_occurred_at_index ON audit_logs (organization_id, occurred_at);
        CREATE INDEX audit_logs_entity_type_entity_id_occurred_at_index ON audit_logs (entity_type, entity_id, occurred_at);
        CREATE INDEX audit_logs_user_id_occurred_at_index ON audit_logs (user_id, occurred_at);
        CREATE INDEX audit_logs_correlation_id_index ON audit_logs (correlation_id);
        CREATE INDEX audit_logs_event_type_index ON audit_logs (event_type);
        ALTER SEQUENCE audit_logs_id_seq OWNED BY audit_logs.id;

        -- 4. Append-only: row trigger (cloned onto every partition) + truncate trigger, RLS, privileges.
        CREATE TRIGGER audit_logs_append_only BEFORE UPDATE OR DELETE ON audit_logs FOR EACH ROW EXECUTE FUNCTION prevent_append_only_mutation();
        CREATE TRIGGER audit_logs_no_truncate BEFORE TRUNCATE ON audit_logs FOR EACH STATEMENT EXECUTE FUNCTION prevent_append_only_mutation();
        SQL);

        // 5. Partitions: every month with data, the current month and three months ahead, plus the default.
        $range = DB::selectOne("SELECT date_trunc('month', LEAST(COALESCE(min(occurred_at), now()), now() - interval '1 month'))::date AS first,
            date_trunc('month', GREATEST(COALESCE(max(occurred_at), now()), now()) + interval '3 months')::date AS last
            FROM audit_logs_unpartitioned");
        DB::statement('CREATE TABLE audit_logs_default PARTITION OF audit_logs DEFAULT');
        DB::statement('REVOKE ALL ON audit_logs_default FROM PUBLIC');
        DB::statement("CREATE TRIGGER audit_logs_default_no_truncate BEFORE TRUNCATE ON audit_logs_default FOR EACH STATEMENT EXECUTE FUNCTION prevent_append_only_mutation()");
        DB::statement("SELECT ensure_audit_log_partition(m::date) FROM generate_series(?::date, ?::date, interval '1 month') AS m", [$range->first, $range->last]);

        // 6. Copy with original ids, prove the copy, drop the old table, continue the sequence.
        DB::statement('INSERT INTO audit_logs SELECT * FROM audit_logs_unpartitioned');
        $counts = DB::selectOne('SELECT (SELECT count(*) FROM audit_logs_unpartitioned) AS old, (SELECT count(*) FROM audit_logs) AS new');
        if ((int) $counts->old !== (int) $counts->new) {
            throw new RuntimeException("audit_logs partition migration lost rows: {$counts->old} -> {$counts->new}");
        }
        DB::statement('DROP TABLE audit_logs_unpartitioned');
        DB::statement("SELECT setval('audit_logs_id_seq', GREATEST((SELECT COALESCE(max(id), 0) FROM audit_logs), (SELECT last_value FROM audit_logs_id_seq)))");

        // 7. RLS and privileges on the parent (same policies as before; partitions are not reachable directly).
        DB::unprepared(<<<'SQL'
        ALTER TABLE audit_logs ENABLE ROW LEVEL SECURITY;
        ALTER TABLE audit_logs FORCE ROW LEVEL SECURITY;
        CREATE POLICY audit_logs_select ON audit_logs FOR SELECT
            USING (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint);
        CREATE POLICY audit_logs_insert ON audit_logs FOR INSERT
            WITH CHECK (organization_id IS NULL OR organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint);
        CREATE POLICY audit_logs_owner_insert ON audit_logs FOR INSERT
            WITH CHECK (organization_id = app_current_owner_org_id());

        GRANT EXECUTE ON FUNCTION ensure_audit_log_partition(date) TO PUBLIC;
        DO $do$
        DECLARE v_role text;
        BEGIN
            FOREACH v_role IN ARRAY ARRAY['veterinar_app', 'veterinar_system'] LOOP
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = v_role) THEN
                    EXECUTE format('GRANT SELECT, INSERT ON audit_logs TO %I', v_role);
                    EXECUTE format('REVOKE UPDATE, DELETE, TRUNCATE ON audit_logs FROM %I', v_role);
                    EXECUTE format('REVOKE ALL ON audit_logs_default FROM %I', v_role);
                END IF;
            END LOOP;
        END
        $do$;
        SQL);
    }

    public function down(): void
    {
        // Irreversible on purpose: un-partitioning an append-only audit trail is not a rollback
        // anyone should run casually. Restore from backup if a plain table is really needed.
    }
};
