<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function testApiAndWebResponsesCarryConservativeHeaders(): void
    {
        foreach (['/api/public/triage/red-flags', '/'] as $uri) {
            $r = $this->get($uri);
            $r->assertHeader('X-Content-Type-Options', 'nosniff');
            $r->assertHeader('X-Frame-Options', 'DENY');
            $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function testHstsOnlyOverHttps(): void
    {
        $this->get('/api/public/triage/red-flags')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/api/public/triage/red-flags')->assertHeader('Strict-Transport-Security');
    }
}
