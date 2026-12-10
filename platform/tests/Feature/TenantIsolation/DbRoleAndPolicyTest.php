<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** A-02 (AUDIT S1, S3): runtime role is unprivileged and every gap table is isolated. */
class DbRoleAndPolicyTest extends TestCase
{
    use UsesRlsRole;

    #[Test]
    public function runtimeRoleIsNotSuperuserAndCannotBypassRls(): void
    {
        $role = DB::selectOne("select rolsuper, rolbypassrls, rolcanlogin from pg_roles where rolname = 'veterinar_app'");

        $this->assertNotNull($role, 'veterinar_app role must exist (migration 0025 / db/bootstrap.sql)');
        $this->assertFalse($role->rolsuper);
        $this->assertFalse($role->rolbypassrls);
    }

    #[Test]
    public function systemRoleBypassesRlsButCannotLogIn(): void
    {
        $role = DB::selectOne("select rolsuper, rolbypassrls, rolcanlogin from pg_roles where rolname = 'veterinar_system'");

        $this->assertNotNull($role);
        $this->assertTrue($role->rolbypassrls);
        $this->assertFalse($role->rolsuper);
        $this->assertFalse($role->rolcanlogin);
    }

    #[Test]
    public function everyRlsTableIsForced(): void
    {
        $rows = DB::select("select relname from pg_class where relkind in ('r', 'p') and not relispartition and relnamespace = 'public'::regnamespace and relrowsecurity and not relforcerowsecurity");

        $this->assertSame([], array_map(fn ($r) => $r->relname, $rows));
    }

    #[Test]
    public function membershipsAreIsolatedPerOrganization(): void
    {
        [$a, $b] = $this->twoOrganizations();
        $this->asOwner(function () use ($a, $b) {
            foreach ([$a, $b] as $org) {
                DB::table('memberships')->insert([
                    'organization_id' => $org, 'plan' => 'starter', 'billing_cycle' => 'monthly', 'price' => 25,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        $this->setDbContext($a);
        $this->assertSame([$a], DB::table('memberships')->pluck('organization_id')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(0, DB::table('memberships')->where('organization_id', $b)->update(['plan' => 'enterprise']));

        $this->setDbContext(null);
        $this->assertSame(0, DB::table('memberships')->count(), 'no context must fail closed');
    }

    #[Test]
    public function organizationLocalesAreIsolatedPerOrganization(): void
    {
        [$a, $b] = $this->twoOrganizations();
        $this->asOwner(function () use ($a, $b) {
            DB::table('organization_locales')->insert([
                ['organization_id' => $a, 'locale' => 'sr', 'name' => 'A'],
                ['organization_id' => $b, 'locale' => 'sr', 'name' => 'B'],
            ]);
        });

        $this->setDbContext($a);
        $this->assertSame(['A'], DB::table('organization_locales')->pluck('name')->all());
    }

    #[Test]
    public function childTablesFollowTheirParentOrganization(): void
    {
        [$a, $b] = $this->twoOrganizations();
        [$ownerA, $ownerB] = $this->asOwner(function () use ($a, $b) {
            $ids = [];
            foreach ([$a, $b] as $org) {
                $ownerId = DB::table('owners')->insertGetId([
                    'organization_id' => $org, 'first_name' => 'O', 'last_name' => (string) $org,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('owner_locales')->insert(['owner_id' => $ownerId, 'locale' => 'sr', 'first_name' => 'Loc'.$org]);
                $ids[] = $ownerId;
            }

            return $ids;
        });

        $this->setDbContext($a);
        $this->assertSame(['Loc'.$a], DB::table('owner_locales')->pluck('first_name')->all());
        $this->assertSame(0, DB::table('owner_locales')->where('owner_id', $ownerB)->count());
        $this->assertSame($ownerA, (int) DB::table('owner_locales')->value('owner_id'));
    }

    #[Test]
    public function tenantCannotWriteGlobalCatalogs(): void
    {
        [$a] = $this->twoOrganizations();
        $this->setDbContext($a);

        $this->assertGreaterThanOrEqual(0, DB::table('species')->count(), 'catalog readable');
        $this->expectException(\Throwable::class);
        DB::table('species')->insert(['code' => 'XX', 'category' => 'exotic', 'name' => json_encode(['en' => 'X']), 'created_at' => now(), 'updated_at' => now()]);
    }

    /** @return array{0:int,1:int} */
    private function twoOrganizations(): array
    {
        $ids = $this->asOwner(fn () => [
            Organization::factory()->create()->id,
            Organization::factory()->create()->id,
        ]);
        $this->actAsAppRole();

        return $ids;
    }
}
