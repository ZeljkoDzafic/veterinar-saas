<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SchemaSnapshot;
use Tests\TestCase;

/**
 * A-14 (AUDIT N11, AGENTS rule 12, ADR-0013): db/schema.sql is a snapshot of what the migrations
 * produce, and it must not drift. CI job `schema-drift` compares a real `pg_dump` byte for byte
 * (scripts/dump-schema.sh); this test is the same guard at structural level and runs with no
 * pg_dump at all, so a forgotten regeneration fails `php artisan test` locally as well.
 *
 * Regenerate after changing a migration:  scripts/dump-schema.sh > db/schema.sql
 */
class SchemaDriftTest extends TestCase
{
    private function snapshotSql(): string
    {
        $path = base_path('../db/schema.sql');
        $this->assertFileExists($path, 'db/schema.sql is missing: scripts/dump-schema.sh > db/schema.sql');

        return (string) file_get_contents($path);
    }

    #[Test]
    public function theSnapshotMatchesTheMigratedDatabase(): void
    {
        $problems = SchemaSnapshot::diff(SchemaSnapshot::fromDump($this->snapshotSql()), SchemaSnapshot::fromDatabase());

        $this->assertSame([], $problems, "db/schema.sql is stale. Regenerate: scripts/dump-schema.sh > db/schema.sql\n".implode("\n", array_slice($problems, 0, 30)));
    }

    #[Test]
    public function aMigrationThatIsNotInTheSnapshotIsDetected(): void
    {
        $snapshot = SchemaSnapshot::fromDump($this->snapshotSql());

        // What a developer who adds an index / column / policy but forgets the snapshot looks like.
        DB::statement('CREATE INDEX vp3_drift_probe_idx ON owners (first_name)');
        DB::statement('ALTER TABLE rooms ADD COLUMN vp3_drift_probe integer');
        DB::statement('CREATE POLICY vp3_drift_probe ON rooms FOR SELECT USING (false)');

        $problems = SchemaSnapshot::diff($snapshot, SchemaSnapshot::fromDatabase());

        $this->assertContains("indexes: 'vp3_drift_probe_idx' exists in the migrated database but not in db/schema.sql", $problems);
        $this->assertContains("columns: 'rooms.vp3_drift_probe' exists in the migrated database but not in db/schema.sql", $problems);
        $this->assertContains("policies: 'rooms.vp3_drift_probe' exists in the migrated database but not in db/schema.sql", $problems);
    }

    #[Test]
    public function aStaleObjectInTheSnapshotIsDetectedToo(): void
    {
        $stale = $this->snapshotSql()."\nCREATE TABLE public.vp3_removed_table (\n    id bigint NOT NULL\n);\n";

        $problems = SchemaSnapshot::diff(SchemaSnapshot::fromDump($stale), SchemaSnapshot::fromDatabase());

        $this->assertContains("tables: 'vp3_removed_table' is in db/schema.sql but not in the migrated database", $problems);
    }

    #[Test]
    public function theSnapshotIsNormalizedAndCarriesTheNewestStructures(): void
    {
        $sql = $this->snapshotSql();

        $this->assertStringNotContainsString('\\restrict', $sql, 'the random pg_dump token makes the file unstable');
        $this->assertStringNotContainsString('OWNER TO', $sql);
        $this->assertDoesNotMatchRegularExpression('/audit_logs_p2\d{5}/', $sql, 'date-dependent partitions are not part of the snapshot');
        $this->assertStringContainsString('PARTITION BY RANGE (occurred_at)', $sql);
        $this->assertStringContainsString('CREATE FUNCTION public.ensure_audit_log_partition', $sql);
        $this->assertStringContainsString('CREATE FUNCTION public.app_current_owner_id', $sql);
        $this->assertStringContainsString('CREATE TABLE public.personal_access_tokens', $sql);
    }

    #[Test]
    public function aRealPgDumpMatchesByteForByteWhenAClientIsAvailable(): void
    {
        $dump = trim((string) shell_exec('command -v pg_dump 2>/dev/null'));
        if ($dump === '') {
            $this->markTestSkipped('no pg_dump here; the CI job schema-drift does the byte-for-byte comparison');
        }

        $env = sprintf(
            'PGHOST=%s PGPORT=%s PGUSER=%s PGPASSWORD=%s PGDATABASE=%s',
            escapeshellarg((string) config('database.connections.pgsql.host')),
            escapeshellarg((string) config('database.connections.pgsql.port')),
            escapeshellarg((string) config('database.connections.pgsql.username')),
            escapeshellarg((string) config('database.connections.pgsql.password')),
            escapeshellarg((string) config('database.connections.pgsql.database')),
        );
        $actual = (string) shell_exec($env.' '.escapeshellarg(base_path('../scripts/dump-schema.sh')).' 2>/dev/null');
        if (trim($actual) === '') {
            $this->markTestSkipped('pg_dump could not dump (client/server version mismatch?)');
        }

        $this->assertSame($this->snapshotSql(), $actual, 'db/schema.sql differs from pg_dump of the migrated database');
    }
}
