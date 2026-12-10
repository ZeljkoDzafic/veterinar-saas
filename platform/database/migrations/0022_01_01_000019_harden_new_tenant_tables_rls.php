<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// VS-001 follow-up: ensure tenant tables added after 0018 are also FORCE RLS + fail-closed.
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'farms' => 'organization_id',
            'farm_herds' => 'organization_id',
            'withdrawal_confirmations' => 'organization_id',
        ];

        foreach ($tables as $table => $column) {
            if (! $this->tableExists($table)) {
                continue;
            }

            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("DROP POLICY IF EXISTS {$table}_org_isolation ON {$table}");
            DB::statement("CREATE POLICY {$table}_org_isolation ON {$table}
                USING ({$column} = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
                WITH CHECK ({$column} = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");
        }
    }

    public function down(): void
    {
        // no-op: hardened policies are safe to retain
    }

    private function tableExists(string $table): bool
    {
        $row = DB::selectOne('SELECT to_regclass(?) as name', ["public.{$table}"]);

        return $row && $row->name !== null;
    }
};
