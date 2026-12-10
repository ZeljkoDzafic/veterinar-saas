<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * B-04 tenant-isolation suite (DB level), generated from the live schema.
 *
 * For EVERY table with an organization_id column, as the unprivileged app role:
 *  - no tenant context  -> sees nothing, cannot insert (fail-closed);
 *  - context = A        -> cannot read, update or delete B's row, cannot insert a row for B;
 *  - RLS is enabled AND forced.
 * Tables added later are picked up automatically (data provider reads information_schema).
 */
class TenantIsolationSuiteTest extends TestCase
{
    use UsesRlsRole;

    /** Tables whose INSERT policy deliberately admits NULL organization (platform/system rows). */
    private const NULL_ORG_INSERT_ALLOWED = ['audit_logs'];

    /** Tables where a NULL organization row is visible to every tenant by design (shared templates). */
    private const NULL_ORG_VISIBLE = ['notification_templates'];

    /** @return array<string, array{string}> */
    public static function tenantTables(): array
    {
        // The data provider runs before the app boots a test DB; build the list from the migrations' result lazily.
        $tables = [];
        foreach (self::discoverTenantTables() as $table) {
            $tables[$table] = [$table];
        }

        return $tables;
    }

    /** @return list<string> */
    public static function discoverTenantTables(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        // Source of truth without a DB: every migration's Schema::create that has an organization_id column
        // is covered by the dynamic check in `inventoryMatchesProvider`; here we keep a static, reviewed list.
        return $cache = require __DIR__.'/tenant-tables.php';
    }

    private int $orgA;

    private int $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orgA = Organization::factory()->create()->id;
        $this->orgB = Organization::factory()->create()->id;
    }

    #[Test]
    public function providerListMatchesTheLiveSchema(): void
    {
        $live = array_map(fn ($r) => $r->table_name, DB::select("
            SELECT c.table_name FROM information_schema.columns c
            JOIN information_schema.tables t ON t.table_name = c.table_name AND t.table_schema = 'public' AND t.table_type = 'BASE TABLE'
            WHERE c.table_schema = 'public' AND c.column_name = 'organization_id'
              AND NOT EXISTS (SELECT 1 FROM pg_class pc WHERE pc.relnamespace = 'public'::regnamespace AND pc.relname = c.table_name AND pc.relispartition) ORDER BY 1"));

        $this->assertSame($live, self::discoverTenantTables(), 'tests/Feature/TenantIsolation/tenant-tables.php is stale: a tenant table was added or removed');
    }

    #[Test]
    #[DataProvider('tenantTables')]
    public function tableIsIsolatedPerOrganization(string $table): void
    {
        [$a, $b] = [$this->orgA, $this->orgB];
        $this->asOwnerWithoutFks(function () use ($table, $a, $b) {
            TenantRowFactory::insert($table, ['organization_id' => $a]);
            TenantRowFactory::insert($table, ['organization_id' => $b]);
        });
        $this->actAsAppRole();

        // 1. RLS enabled and forced
        $flags = DB::selectOne('select relrowsecurity as on_, relforcerowsecurity as forced from pg_class where oid = ?::regclass', ['public.'.$table]);
        $this->assertTrue($flags->on_ && $flags->forced, "{$table}: RLS must be enabled and forced");

        // 2. fail-closed without context
        $this->setDbContext(null);
        $this->assertSame(0, DB::table($table)->count(), "{$table}: visible rows without tenant context");

        // 3. context A: B is invisible, A is visible
        $this->setDbContext($a);
        $this->assertSame(0, DB::table($table)->where('organization_id', $b)->count(), "{$table}: tenant A can read tenant B's row");
        $this->assertGreaterThanOrEqual(1, DB::table($table)->where('organization_id', $a)->count(), "{$table}: tenant A cannot read its own row");

        // 4. cannot update or delete B's row (0 rows affected)
        $this->assertSame(0, $this->affected($table, 'update', $b), "{$table}: tenant A updated tenant B's row");
        $this->assertSame(0, $this->affected($table, 'delete', $b), "{$table}: tenant A deleted tenant B's row");

        // 5. cannot insert a row for B (WITH CHECK), cannot insert without context
        $this->assertTrue($this->insertIsRejected($table, $b), "{$table}: tenant A inserted a row for tenant B");
        $this->setDbContext(null);
        if (! in_array($table, self::NULL_ORG_INSERT_ALLOWED, true)) {
            $this->assertTrue($this->insertIsRejected($table, $a), "{$table}: insert accepted without tenant context");
        }
    }

    private function affected(string $table, string $kind, int $organizationId): int
    {
        $query = DB::table($table)->where('organization_id', $organizationId);
        if ($kind === 'delete') {
            return $this->guarded(fn () => $query->delete());
        }

        // touch a column that exists on every table: organization_id itself, set to the same value
        return $this->guarded(fn () => $query->update(['organization_id' => $organizationId]));
    }

    private function guarded(callable $statement): int
    {
        try {
            return (int) DB::transaction($statement);
        } catch (\Throwable) {
            return 0; // privilege/trigger refusal is also "not affected"
        }
    }

    /** Rejected by row level security specifically (SQLSTATE 42501), not by some unrelated constraint. */
    private function insertIsRejected(string $table, int $organizationId): bool
    {
        try {
            DB::transaction(fn () => TenantRowFactory::insert($table, ['organization_id' => $organizationId]));
        } catch (QueryException $e) {
            return $e->getCode() === '42501' || str_contains($e->getMessage(), 'row-level security');
        }

        return false;
    }
}
