<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Schema-introspecting row factory (B-04): builds a valid row for ANY table straight from
 * information_schema, so the tenant-isolation suite covers every tenant table, including ones
 * added later, without a hand-written factory per model. It must run on the privileged
 * connection with FK checks relaxed (SET LOCAL session_replication_role = replica); the caller
 * (UsesRlsRole::asOwner) arranges that.
 *
 * Eloquent model factories remain the tool for behavioural tests; this one exists to put rows
 * of two organizations next to each other for isolation proofs.
 */
class TenantRowFactory
{
    private static int $sequence = 0;

    /** @var array<string, list<array<string, mixed>>> */
    private static array $columns = [];

    /** @var array<string, array<string, list<string>>> */
    private static array $checks = [];

    /**
     * Insert one row and return its primary key (or null for tables without a single `id`).
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function insert(string $table, array $overrides = []): int|string|null
    {
        $row = [];
        foreach (self::columns($table) as $column) {
            $name = $column['column_name'];
            if (array_key_exists($name, $overrides)) {
                $row[$name] = $overrides[$name];

                continue;
            }
            if ($column['is_generated'] === 'ALWAYS' || $column['is_identity'] === 'YES' || $column['column_default'] !== null || $column['is_nullable'] === 'YES') {
                continue;
            }
            $row[$name] = self::valueFor($table, $column);
        }

        $hasId = collect(self::columns($table))->contains(fn ($c) => $c['column_name'] === 'id');
        $columns = implode(', ', array_map(fn ($c) => '"'.$c.'"', array_keys($row)));
        $placeholders = implode(', ', array_fill(0, count($row), '?'));
        $sql = $row === []
            ? "INSERT INTO \"{$table}\" DEFAULT VALUES"
            : "INSERT INTO \"{$table}\" ({$columns}) VALUES ({$placeholders})";
        $bindings = array_map(fn ($v) => is_array($v) ? json_encode($v) : $v, array_values($row));

        if ($hasId) {
            return DB::selectOne($sql.' RETURNING id', $bindings)->id;
        }
        DB::insert($sql, $bindings);

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function columns(string $table): array
    {
        return self::$columns[$table] ??= array_map(fn ($r) => (array) $r, DB::select(
            "SELECT column_name, data_type, udt_name, is_nullable, column_default, is_generated, is_identity, character_maximum_length
             FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? ORDER BY ordinal_position",
            [$table],
        ));
    }

    /** @return list<string> tables (base tables) in the public schema */
    public static function tables(): array
    {
        return array_map(fn ($r) => $r->table_name, DB::select(
            "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
               AND NOT EXISTS (SELECT 1 FROM pg_class pc WHERE pc.relnamespace = 'public'::regnamespace AND pc.relname = table_name AND pc.relispartition) ORDER BY 1",
        ));
    }

    /** @param  array<string, mixed>  $column */
    private static function valueFor(string $table, array $column): mixed
    {
        $name = $column['column_name'];
        $n = ++self::$sequence;

        if (isset(self::allowedValues($table)[$name])) {
            return self::allowedValues($table)[$name][0];
        }

        // stock_transfers (TG-09) is visible to TWO organizations: the sender (organization_id) and the receiver.
        // The generated row's receiver is a third party, never organization A or B of the suite, so "tenant A
        // cannot see/update/delete B's row" stays a true statement (receiver access is proven in InterOrganizationTransferTest).
        if ($table === 'stock_transfers' && $name === 'receiver_organization_id') {
            return 900000000 + $n;
        }

        $enum = DB::select('SELECT e.enumlabel FROM pg_type t JOIN pg_enum e ON e.enumtypid = t.oid WHERE t.typname = ? ORDER BY e.enumsortorder LIMIT 1', [$column['udt_name']]);
        if ($enum !== []) {
            return $enum[0]->enumlabel;
        }

        return match (true) {
            // Large, unlikely-to-collide ids: a generated foreign key must never equal a real organization id.
            in_array($column['udt_name'], ['int4', 'int8'], true) => 500000000 + $n,
            $column['udt_name'] === 'int2' => 1,
            in_array($column['udt_name'], ['numeric', 'float4', 'float8'], true) => 1,
            $column['udt_name'] === 'bool' => false,
            $column['udt_name'] === 'date' => '2026-01-01',
            in_array($column['udt_name'], ['timestamp', 'timestamptz'], true) => '2026-01-01 10:00:00',
            $column['udt_name'] === 'time' || $column['udt_name'] === 'timetz' => '10:00:00',
            in_array($column['udt_name'], ['json', 'jsonb'], true) => '{}',
            $column['udt_name'] === 'uuid' => (string) Str::uuid(),
            $column['udt_name'] === 'bpchar' => substr('x'.$n, 0, (int) ($column['character_maximum_length'] ?: 2)),
            default => 't'.$n.'x',
        };
    }

    /**
     * Values permitted by CHECK constraints of the form (col)::text = ANY (ARRAY[...]).
     *
     * @return array<string, list<string>>
     */
    private static function allowedValues(string $table): array
    {
        if (isset(self::$checks[$table])) {
            return self::$checks[$table];
        }

        $allowed = [];
        foreach (DB::select("SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint WHERE contype = 'c' AND conrelid = ?::regclass", ['public.'.$table]) as $row) {
            if (preg_match('/\(\(?"?(\w+)"?\)?(?:::text)? = ANY \(\(?ARRAY\[(.+?)\]/', $row->def, $m)
                && preg_match_all("/'([^']*)'/", $m[2], $values)) {
                $allowed[$m[1]] = $values[1];
            }
        }

        return self::$checks[$table] = $allowed;
    }
}
