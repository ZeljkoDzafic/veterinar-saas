<?php

namespace Tests\Feature\Audit;

use App\Support\Audit\AuditLogger;
use App\Support\Audit\AuditPartitions;
use App\Support\Deploy\DeployChecker;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * A-13 (AUDIT N12): audit_logs is partitioned by month, stays append-only, keeps its RLS, and the
 * migration preserves existing rows.
 */
class AuditPartitioningTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private function thisMonth(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')->startOfMonth();
    }

    #[Test]
    public function theTableIsRangePartitionedWithCurrentAndFutureMonthsAndADefault(): void
    {
        $partitions = app(AuditPartitions::class);

        $this->assertTrue($partitions->isPartitioned());
        $this->assertSame([], $partitions->missing(3), 'current month and three ahead exist after migrating');
        $this->assertNotNull(DB::selectOne("select to_regclass('public.audit_logs_default') as t")->t);
    }

    #[Test]
    public function aRowLandsInThePartitionOfItsMonthThroughTheParentAsTheAppRole(): void
    {
        $org = $this->makeOrg('Audit');
        $this->actAsAppRole();
        $this->setDbContext($org->id);

        app(AuditLogger::class)->record('test.event', null, ['count' => 1], organizationId: $org->id, entityType: 'organizations', entityId: $org->id);

        $row = DB::selectOne('select tableoid::regclass::text as part from audit_logs');
        $this->assertSame('audit_logs_p'.$this->thisMonth()->format('Ym'), $row->part);
    }

    #[Test]
    public function rowLevelSecurityStillSeparatesOrganizationsOnThePartitionedTable(): void
    {
        $a = $this->makeOrg('A');
        $b = $this->makeOrg('B');
        $this->actAsAppRole();
        $this->setDbContext($a->id);
        app(AuditLogger::class)->record('a.event', null, [], organizationId: $a->id, entityType: 'organizations', entityId: $a->id);
        $this->setDbContext($b->id);
        app(AuditLogger::class)->record('b.event', null, [], organizationId: $b->id, entityType: 'organizations', entityId: $b->id);

        $this->assertSame(['b.event'], array_map(fn ($r) => $r->event_type, DB::select('select event_type from audit_logs')));
        $this->setDbContext(null);
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    #[Test]
    public function appendOnlyHoldsOnTheParentAndOnEveryPartitionEvenForTheOwner(): void
    {
        DB::table('audit_logs')->insert(['event_type' => 'x', 'entity_type' => 'y', 'occurred_at' => now()]);
        $partition = 'audit_logs_p'.$this->thisMonth()->format('Ym');

        foreach ([
            'UPDATE audit_logs SET event_type = \'z\'',
            'DELETE FROM audit_logs',
            "UPDATE {$partition} SET event_type = 'z'",
            "DELETE FROM {$partition}",
            'TRUNCATE audit_logs',
            "TRUNCATE {$partition}",
        ] as $sql) {
            DB::statement('SAVEPOINT s');
            try {
                DB::statement($sql);
                $this->fail("must be blocked: {$sql}");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage(), $sql);
            }
            DB::statement('ROLLBACK TO SAVEPOINT s');
        }
        $this->assertSame(1, DB::table('audit_logs')->count());
    }

    #[Test]
    public function theAppRoleHasNoPrivilegeOnPartitionsAndCannotMutateTheParent(): void
    {
        $this->actAsAppRole();
        $partition = 'audit_logs_p'.$this->thisMonth()->format('Ym');

        foreach (["select count(*) from {$partition}", 'select count(*) from audit_logs_default', "insert into {$partition} (event_type, entity_type, occurred_at) values ('x', 'y', now())"] as $sql) {
            DB::statement('SAVEPOINT s');
            try {
                DB::select($sql);
                $this->fail("partition must not be directly reachable: {$sql}");
            } catch (QueryException $e) {
                $this->assertStringContainsString('permission denied', $e->getMessage());
            }
            DB::statement('ROLLBACK TO SAVEPOINT s');
        }

        foreach (['update audit_logs set event_type = 1', 'delete from audit_logs', 'truncate audit_logs'] as $sql) {
            DB::statement('SAVEPOINT s');
            try {
                DB::statement($sql);
                $this->fail("must be denied: {$sql}");
            } catch (QueryException $e) {
                $this->assertStringContainsString('permission denied', $e->getMessage());
            }
            DB::statement('ROLLBACK TO SAVEPOINT s');
        }
    }

    #[Test]
    public function theCommandCreatesFutureMonthsAsTheUnprivilegedAppRoleAndIsIdempotent(): void
    {
        $this->actAsAppRole();

        $this->artisan('audit:partitions', ['--ahead' => 6])->assertExitCode(0);
        $this->artisan('audit:partitions', ['--ahead' => 6])->assertExitCode(0);

        $this->actAsOwnerRole();
        $this->assertSame([], app(AuditPartitions::class)->missing(6));
        $this->assertSame(1, (int) DB::selectOne("select count(*) as n from pg_class where relname = ?", ['audit_logs_p'.$this->thisMonth()->addMonths(6)->format('Ym')])->n);
    }

    #[Test]
    public function aRowOfAMonthWithoutPartitionIsNotLostAndTheGateAndCommandSaySo(): void
    {
        DB::table('audit_logs')->insert(['event_type' => 'far.future', 'entity_type' => 'y', 'occurred_at' => '2041-05-01 10:00:00']);

        $this->assertSame(1, app(AuditPartitions::class)->defaultRows());
        $this->artisan('audit:partitions', ['--ahead' => 1])->assertExitCode(1);
        $this->assertFalse((new DeployChecker)->auditPartitions()[0]);
    }

    #[Test]
    public function theGatePassesUnderTheAppRoleOnAFreshDatabase(): void
    {
        $this->actAsAppRole();

        $this->assertSame([true], [(new DeployChecker)->auditPartitions()[0]], (new DeployChecker)->auditPartitions()[1]);
    }

    #[Test]
    public function retentionNeverDeletesItOnlyReportsAndDetachesOnRequest(): void
    {
        DB::statement("select ensure_audit_log_partition('2020-01-15')");
        DB::table('audit_logs')->insert(['event_type' => 'old', 'entity_type' => 'y', 'occurred_at' => '2020-01-20 10:00:00']);
        config(['audit.retention_months' => 12]);

        $this->artisan('audit:partitions', ['--ahead' => 1])->expectsOutputToContain('retention candidate')->assertExitCode(0);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'old')->count());

        $this->artisan('audit:partitions', ['--ahead' => 1, '--detach-expired' => true])->expectsOutputToContain('detached audit_logs_p202001')->assertExitCode(0);

        $this->assertSame(0, DB::table('audit_logs')->where('event_type', 'old')->count(), 'no longer part of the live table');
        $this->assertSame(1, DB::table('audit_logs_p202001')->count(), 'the rows still exist in the detached partition');
    }

    #[Test]
    public function theMigrationPreservesExistingRowsIdsAndGuarantees(): void
    {
        // Rebuild the pre-migration shape (plain table, old constraint/index names) with real rows,
        // then run the migration itself against it.
        DB::unprepared(<<<'SQL'
        DROP TABLE audit_logs CASCADE;
        CREATE TABLE audit_logs (
            id bigserial PRIMARY KEY,
            organization_id bigint NULL REFERENCES organizations (id) ON DELETE CASCADE,
            event_type varchar(255) NOT NULL,
            entity_type varchar(255) NOT NULL,
            entity_id bigint NULL,
            user_id bigint NULL REFERENCES users (id) ON DELETE SET NULL,
            ip_address varchar(255) NULL, user_agent varchar(255) NULL,
            old_values json NULL, new_values json NULL, metadata json NULL,
            correlation_id varchar(255) NULL, session_id varchar(255) NULL,
            occurred_at timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX audit_logs_organization_id_occurred_at_index ON audit_logs (organization_id, occurred_at);
        CREATE INDEX audit_logs_event_type_index ON audit_logs (event_type);
        INSERT INTO audit_logs (id, event_type, entity_type, entity_id, metadata, occurred_at) VALUES
            (7,  'old.a', 'x', 1, '{"k":"v"}', '2025-03-10 10:00:00'),
            (9,  'old.b', 'x', 2, NULL,        '2026-11-30 23:59:59'),
            (12, 'old.c', 'x', 3, NULL,        '2026-12-10 08:00:00');
        SELECT setval('audit_logs_id_seq', 12);
        SQL);
        $before = DB::select('select id, event_type, entity_id, metadata, occurred_at from audit_logs order by id');

        (include database_path('migrations/0032_01_01_000029_partition_audit_logs.php'))->up();

        $this->assertTrue(app(AuditPartitions::class)->isPartitioned());
        $after = DB::select('select id, event_type, entity_id, metadata, occurred_at from audit_logs order by id');
        $this->assertEquals($before, $after, 'same rows, same ids, same timestamps');
        $this->assertSame(0, app(AuditPartitions::class)->defaultRows(), 'every old month got its own partition');
        $this->assertSame('audit_logs_p202503', DB::selectOne("select tableoid::regclass::text as p from audit_logs where id = 7")->p);
        $this->assertNull(DB::selectOne("select to_regclass('public.audit_logs_unpartitioned') as t")->t, 'the old table is gone');

        // the sequence continues after the highest copied id
        DB::table('audit_logs')->insert(['event_type' => 'new', 'entity_type' => 'x', 'occurred_at' => now()]);
        $this->assertGreaterThan(12, (int) DB::table('audit_logs')->where('event_type', 'new')->value('id'));

        // guarantees re-established
        $this->assertTrue((bool) DB::selectOne("select relforcerowsecurity as f from pg_class where oid = 'audit_logs'::regclass")->f);
        $this->assertSame(3, (int) DB::selectOne("select count(*) as n from pg_policies where tablename = 'audit_logs'")->n);
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('append-only');
        DB::statement("update audit_logs set event_type = 'z'");
    }
}
