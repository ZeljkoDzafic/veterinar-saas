<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * Structural view of a schema, taken either from a pg_dump snapshot (db/schema.sql) or from the
 * live migrated database, so that "the snapshot is stale" can be proven in the test suite WITHOUT a
 * pg_dump binary. The CI job `schema-drift` does the byte-for-byte comparison with a real pg_dump;
 * this class is the same check at structural level (tables, columns, indexes, policies, triggers,
 * functions, RLS flags) and runs everywhere. Date-dependent monthly audit partitions are ignored
 * on both sides (they are created by `php artisan audit:partitions`, not by migrations).
 */
final class SchemaSnapshot
{
    private const PARTITION = '/^audit_logs_p2\d{5}$/';

    /** @return array<string, list<string>> */
    public static function fromDump(string $sql): array
    {
        $out = ['tables' => [], 'columns' => [], 'indexes' => [], 'policies' => [], 'triggers' => [], 'functions' => [], 'rls' => [], 'force_rls' => []];

        preg_match_all('/^CREATE TABLE public\.(\w+) \(\n(.*?)\n\)(?:\s*PARTITION BY [^;]+)?;/ms', $sql, $tables, PREG_SET_ORDER);
        foreach ($tables as [, $table, $body]) {
            $out['tables'][] = $table;
            foreach (explode("\n", $body) as $line) {
                $line = trim(rtrim(trim($line), ','));
                if ($line === '' || str_starts_with($line, 'CONSTRAINT ')) {
                    continue;
                }
                $out['columns'][] = $table.'.'.trim(strtok($line, ' '), '"');
            }
        }

        preg_match_all('/^CREATE (?:UNIQUE )?INDEX (\w+) ON /m', $sql, $m);
        $out['indexes'] = $m[1];
        preg_match_all('/^CREATE POLICY (\w+) ON public\.(\w+)/m', $sql, $m, PREG_SET_ORDER);
        $out['policies'] = array_map(fn ($x) => $x[2].'.'.$x[1], $m);
        preg_match_all('/^CREATE TRIGGER (\w+) [^\n]*? ON public\.(\w+) /m', $sql, $m, PREG_SET_ORDER);
        $out['triggers'] = array_map(fn ($x) => $x[2].'.'.$x[1], $m);
        preg_match_all('/^CREATE FUNCTION public\.(\w+)\(/m', $sql, $m);
        $out['functions'] = $m[1];
        preg_match_all('/^ALTER TABLE (?:ONLY )?public\.(\w+) ENABLE ROW LEVEL SECURITY;/m', $sql, $m);
        $out['rls'] = $m[1];
        preg_match_all('/^ALTER TABLE (?:ONLY )?public\.(\w+) FORCE ROW LEVEL SECURITY;/m', $sql, $m);
        $out['force_rls'] = $m[1];

        return self::sorted($out);
    }

    /** @return array<string, list<string>> */
    public static function fromDatabase(): array
    {
        $col = fn (string $sql) => array_map(fn ($r) => (string) array_values((array) $r)[0], DB::select($sql));

        $out = [
            'tables' => $col("SELECT c.relname FROM pg_class c WHERE c.relnamespace = 'public'::regnamespace AND c.relkind IN ('r', 'p')"),
            'columns' => $col("SELECT c.relname || '.' || a.attname FROM pg_attribute a JOIN pg_class c ON c.oid = a.attrelid
                WHERE c.relnamespace = 'public'::regnamespace AND c.relkind IN ('r', 'p') AND a.attnum > 0 AND NOT a.attisdropped"),
            'indexes' => $col("SELECT i.relname FROM pg_index x JOIN pg_class i ON i.oid = x.indexrelid JOIN pg_class t ON t.oid = x.indrelid
                WHERE t.relnamespace = 'public'::regnamespace AND NOT x.indisprimary AND NOT EXISTS (SELECT 1 FROM pg_constraint k WHERE k.conindid = i.oid)"),
            'policies' => $col("SELECT tablename || '.' || policyname FROM pg_policies WHERE schemaname = 'public'"),
            'triggers' => $col("SELECT c.relname || '.' || t.tgname FROM pg_trigger t JOIN pg_class c ON c.oid = t.tgrelid
                WHERE c.relnamespace = 'public'::regnamespace AND NOT t.tgisinternal AND t.tgparentid = 0"),
            'functions' => $col("SELECT p.proname FROM pg_proc p WHERE p.pronamespace = 'public'::regnamespace
                AND NOT EXISTS (SELECT 1 FROM pg_depend d WHERE d.objid = p.oid AND d.deptype = 'e')"),
            'rls' => $col("SELECT relname FROM pg_class WHERE relnamespace = 'public'::regnamespace AND relkind IN ('r', 'p') AND relrowsecurity"),
            'force_rls' => $col("SELECT relname FROM pg_class WHERE relnamespace = 'public'::regnamespace AND relkind IN ('r', 'p') AND relforcerowsecurity"),
        ];

        return self::sorted($out);
    }

    /**
     * Unique indexes created through UNIQUE constraints and primary keys are part of the table
     * definition in a dump, so they are compared through the table/column lists only.
     *
     * @param  array<string, list<string>>  $snapshot
     * @param  array<string, list<string>>  $live
     * @return list<string> human readable differences, empty when the snapshot is current
     */
    public static function diff(array $snapshot, array $live): array
    {
        $problems = [];
        foreach ($snapshot as $kind => $names) {
            $missingInSnapshot = array_diff($live[$kind], $names);
            $staleInSnapshot = array_diff($names, $live[$kind]);
            foreach ($missingInSnapshot as $n) {
                $problems[] = "{$kind}: '{$n}' exists in the migrated database but not in db/schema.sql";
            }
            foreach ($staleInSnapshot as $n) {
                $problems[] = "{$kind}: '{$n}' is in db/schema.sql but not in the migrated database";
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, list<string>>  $parts
     * @return array<string, list<string>>
     */
    private static function sorted(array $parts): array
    {
        foreach ($parts as $kind => $names) {
            $names = array_values(array_unique(array_filter(
                $names,
                fn ($n) => ! preg_match(self::PARTITION, explode('.', (string) $n)[0]) && ! preg_match('/^audit_logs_p2\d{5}_/', (string) $n) && ! preg_match('/\.audit_logs_p2\d{5}/', (string) $n),
            )));
            sort($names);
            $parts[$kind] = $names;
        }

        return $parts;
    }
}
