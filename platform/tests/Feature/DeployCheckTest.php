<?php

namespace Tests\Feature;

use App\Support\Deploy\DeployChecker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DeployCheckTest extends TestCase
{
    #[Test]
    public function commandIsRegisteredAndFailsWhenARequirementIsNotMet(): void
    {
        // Test DB runs as a superuser and two tenant tables have no RLS: the gate must say no.
        $this->artisan('deploy:check')->assertExitCode(1);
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
    public function tenantRlsCheckReportsKnownGaps(): void
    {
        [$ok, $message] = (new DeployChecker)->tenantRls();

        $this->assertFalse($ok);
        $this->assertStringContainsString('memberships', $message);
    }
}
