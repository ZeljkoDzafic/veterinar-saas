<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class PublicRedFlagsTest extends TestCase
{
    public function test_red_flags_are_public_informational_and_match_the_contract_shape(): void
    {
        $response = $this->getJson('/api/public/triage/red-flags')->assertOk();

        $this->assertNotEmpty($response->json('red_flags'));
        $this->assertNotEmpty($response->json('disclaimer'));
        foreach ($response->json('red_flags') as $item) {
            foreach (['code', 'name', 'symptoms', 'urgency', 'action'] as $key) {
                $this->assertArrayHasKey($key, $item);
            }
        }
    }
}
