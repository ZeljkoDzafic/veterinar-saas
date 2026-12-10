<?php

namespace Tests\Feature\TenantIsolation;

use App\Jobs\Middleware\InTenantContext;
use App\Models\Organization;
use App\Support\Tenancy\SystemContext;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantRunner;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** A-02: queue jobs and commands run under a per-organization RLS context, as the app role. */
class TenantExecutionContextTest extends TestCase
{
    use UsesRlsRole;

    private int $orgA;

    private int $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orgA = Organization::factory()->create()->id;
        $this->orgB = Organization::factory()->create()->id;
        $this->actAsAppRole();
    }

    private function guc(): string
    {
        return (string) DB::selectOne("select current_setting('app.current_organization_id', true) as v")->v;
    }

    #[Test]
    public function jobMiddlewareSetsAndRestoresTheOrganizationContext(): void
    {
        $seen = null;
        (new InTenantContext($this->orgA))->handle(new \stdClass, function () use (&$seen) {
            $seen = $this->guc();
        });

        $this->assertSame((string) $this->orgA, $seen);
        $this->assertContains($this->guc(), ['', '0'], 'context must not leak after the job');
    }

    #[Test]
    public function jobWithoutOrganizationIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new InTenantContext(null))->handle(new \stdClass, fn () => null);
    }

    #[Test]
    public function systemContextListsOrganizationsAndDropsBackToTheAppRole(): void
    {
        $this->assertSame(0, DB::table('organizations')->count(), 'app role without context sees nothing');

        $ids = SystemContext::run(fn () => DB::table('organizations')->pluck('id')->map(fn ($v) => (int) $v)->all());

        $this->assertEqualsCanonicalizing([$this->orgA, $this->orgB], $ids);
        $this->assertSame('veterinar_app', DB::selectOne('select current_user as u')->u);
    }

    #[Test]
    public function runnerVisitsEachOrganizationInItsOwnContext(): void
    {
        $visited = [];
        app(TenantRunner::class)->eachOrganization(function (int $id) use (&$visited) {
            $visited[$id] = $this->guc();
        });

        $this->assertSame([$this->orgA => (string) $this->orgA, $this->orgB => (string) $this->orgB], $visited);
        $this->assertSame(0, DB::table('organizations')->count());
    }

    #[Test]
    public function appRoleCannotEscalateOutsideTheSystemContextHelper(): void
    {
        $this->assertFalse((bool) DB::selectOne("select rolsuper or rolbypassrls as b from pg_roles where rolname = current_user")->b);
        $this->assertSame(app(TenantContext::class), app('tenant'));
    }
}
