<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// A-03 (AUDIT-2026-12 S8): audit trail that is really append-only.
// - TRUNCATE was not blocked by the existing row trigger.
// - entity_id becomes nullable: auth/tenant/platform events have no entity.
// - consent_audit_log gets the same immutability.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE audit_logs ALTER COLUMN entity_id DROP NOT NULL');

        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE FUNCTION prevent_append_only_mutation() RETURNS trigger AS $$
        BEGIN
            RAISE EXCEPTION '% is append-only', TG_TABLE_NAME USING ERRCODE = 'insufficient_privilege';
        END;
        $$ LANGUAGE plpgsql
        SQL);

        foreach (['audit_logs', 'consent_audit_log'] as $table) {
            DB::statement("DROP TRIGGER IF EXISTS {$table}_append_only ON {$table}");
            DB::statement("CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION prevent_append_only_mutation()");
            DB::statement("DROP TRIGGER IF EXISTS {$table}_no_truncate ON {$table}");
            DB::statement("CREATE TRIGGER {$table}_no_truncate BEFORE TRUNCATE ON {$table} FOR EACH STATEMENT EXECUTE FUNCTION prevent_append_only_mutation()");
        }
    }

    public function down(): void
    {
        foreach (['audit_logs', 'consent_audit_log'] as $table) {
            DB::statement("DROP TRIGGER IF EXISTS {$table}_no_truncate ON {$table}");
        }
        DB::statement('DROP TRIGGER IF EXISTS consent_audit_log_append_only ON consent_audit_log');
    }
};
