<?php

namespace Tests\Feature;

use App\Support\Deploy\DeployChecker;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

class DeployCheckTest extends TestCase
{
    use UsesRlsRole;

    #[Test]
    public function gateFailsOnThePrivilegedOwnerConnection(): void
    {
        // The test connection is a superuser: RLS would be bypassed, the gate must say no.
        $this->artisan('deploy:check')->assertExitCode(1);
        $this->assertFalse((new DeployChecker)->databaseRole()[0]);
    }

    #[Test]
    public function gatePassesUnderTheUnprivilegedRuntimeRole(): void
    {
        $this->actAsAppRole();

        $failed = array_filter((new DeployChecker)->run(), fn ($r) => ! $r[0]);

        $this->assertSame([], $failed, 'deploy:check must be able to pass with the real app role');
        $this->artisan('deploy:check')->assertExitCode(0);
    }

    #[Test]
    public function missingForceRlsOrPolicyIsReported(): void
    {
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE rooms NO FORCE ROW LEVEL SECURITY');
        $this->assertFalse((new DeployChecker)->rlsForced()[0]);

        \Illuminate\Support\Facades\DB::statement('DROP POLICY rooms_org_isolation ON rooms');
        $this->assertFalse((new DeployChecker)->rlsPolicies()[0]);
    }

    #[Test]
    public function debugInProductionFails(): void
    {
        config(['app.env' => 'production', 'app.debug' => true]);
        $this->assertFalse((new DeployChecker)->appConfig()[0]);

        config(['app.debug' => false]);
        $this->assertTrue((new DeployChecker)->appConfig()[0]);
    }

    #[Test]
    public function enabledFiscalizationWithoutCertificateFails(): void
    {
        $this->assertTrue((new DeployChecker)->fiscalization()[0]);

        config(['fiscalization.jurisdictions.fbi.enabled' => true, 'fiscalization.jurisdictions.fbi.cert' => null]);
        $this->assertFalse((new DeployChecker)->fiscalization()[0]);
    }

    #[Test]
    public function missingKeyAndNonSerbianLocaleFail(): void
    {
        config(['app.key' => '']);
        $this->assertFalse((new DeployChecker)->appKey()[0]);

        config(['app.locale' => 'sr-Cyrl']);
        $this->assertFalse((new DeployChecker)->locale()[0]);
    }

    #[Test]
    public function everyTenantTableHasRls(): void
    {
        [$ok, $message] = (new DeployChecker)->tenantRls();

        $this->assertTrue($ok, $message);
    }
}
