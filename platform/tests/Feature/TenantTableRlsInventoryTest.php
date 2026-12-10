<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Every table with an organization_id column must have row level security enabled.
 *
 * KNOWN_GAPS documents tables that currently violate this (AUDIT-2026-12 S3).
 * The list must only ever shrink: a gap that gets fixed must be removed here.
 */
class TenantTableRlsInventoryTest extends TestCase
{
    private const KNOWN_GAPS = [];

    /** RLS enabled but no policy: denies every non-owner role (AUDIT-2026-12 S3). */
    private const KNOWN_NO_POLICY = [];

    /** @return list<string> */
    private function tenantTablesWithoutRls(): array
    {
        $rows = DB::select("
            SELECT c.table_name
            FROM information_schema.columns c
            JOIN pg_tables t ON t.tablename = c.table_name AND t.schemaname = 'public'
            WHERE c.table_schema = 'public'
              AND c.column_name = 'organization_id'
              AND NOT t.rowsecurity
              AND NOT EXISTS (SELECT 1 FROM pg_class pc WHERE pc.relnamespace = 'public'::regnamespace AND pc.relname = c.table_name AND pc.relispartition)
            ORDER BY 1
        ");

        return array_map(fn ($r) => $r->table_name, $rows);
    }

    #[Test]
    public function noNewTenantTableIsMissingRls(): void
    {
        $unexpected = array_values(array_diff($this->tenantTablesWithoutRls(), self::KNOWN_GAPS));

        $this->assertSame([], $unexpected, 'Tenant tables without RLS: '.implode(', ', $unexpected));
    }

    #[Test]
    public function knownGapListContainsOnlyRealGaps(): void
    {
        $actual = $this->tenantTablesWithoutRls();
        $stale = array_values(array_diff(self::KNOWN_GAPS, $actual));

        $this->assertSame([], $stale, 'Gap fixed, remove from KNOWN_GAPS: '.implode(', ', $stale));
    }

    #[Test]
    public function rlsPoliciesExistForEveryRlsTable(): void
    {
        $rows = DB::select("
            SELECT t.tablename FROM pg_tables t
            WHERE t.schemaname = 'public' AND t.rowsecurity
              AND NOT EXISTS (SELECT 1 FROM pg_class pc WHERE pc.relnamespace = 'public'::regnamespace AND pc.relname = t.tablename AND pc.relispartition)
              AND NOT EXISTS (SELECT 1 FROM pg_policies p WHERE p.schemaname = 'public' AND p.tablename = t.tablename)
        ");

        $missing = array_map(fn ($r) => $r->tablename, $rows);
        sort($missing);

        $this->assertSame(self::KNOWN_NO_POLICY, $missing, 'RLS tables without policy changed; update KNOWN_NO_POLICY.');
    }
}
