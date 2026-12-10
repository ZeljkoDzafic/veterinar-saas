<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SmokeRoutesTest extends TestCase
{
    #[Test]
    public function healthEndpointIsUp(): void
    {
        $this->get('/up')->assertOk();
    }

    #[Test]
    public function rootRendersLandingPageInsteadOfFailing(): void
    {
        $this->get('/')->assertOk()->assertSee('Moj Veterinar');
    }

    #[Test]
    public function practiceAndPlatformLoginRender(): void
    {
        $this->get('/practice/login')->assertOk();
        $this->get('/platform/login')->assertOk();
    }

    #[Test]
    public function publicDirectoryEndpointsAnswerWithoutServerError(): void
    {
        $this->getJson('/api/public/emergency-numbers')->assertOk();
        $this->getJson('/api/public/species')->assertOk();
        $this->getJson('/api/public/practices')->assertOk();
    }

    #[Test]
    public function portalRequiresAuthentication(): void
    {
        $this->getJson('/api/portal/animals')->assertUnauthorized();
    }
}
