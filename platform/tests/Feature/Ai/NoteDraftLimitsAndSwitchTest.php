<?php

namespace Tests\Feature\Ai;

use App\Domain\Clinical\Ai\AiCompletion;
use App\Domain\Clinical\Ai\AiDisabledException;
use App\Domain\Clinical\Ai\AiGateway;
use App\Domain\Clinical\Ai\AiGatewayException;
use App\Domain\Clinical\Ai\AiRateLimitedException;
use App\Domain\Clinical\Ai\AiUsageMeter;
use App\Domain\Clinical\Ai\NoteDraftService;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeAiGateway;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** E-04: per-practice switch (entitlement + opt-in), minute and daily limits, cost counters, audit without text. */
class NoteDraftLimitsAndSwitchTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private string $uid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Ambulanta AI limit');
        $this->uid = (string) $this->makeUser('ai-limit@example.test')->id;
        config([
            'ai.note_draft.enabled' => true,
            'ai.note_draft.daily_limit_per_practice' => 0,
            'ai.note_draft.rate_limit_per_user_per_minute' => 0,
            'ai.note_draft.rate_limit_per_practice_per_minute' => 0,
        ]);
        RateLimiter::clear('ai-note:o:'.$this->org->id);
    }

    private function optIn(Organization $org, bool $on = true): void
    {
        $org->forceFill(['settings' => ['ai' => ['note_draft' => $on]]])->save();
    }

    private function service(AiGateway $gateway): NoteDraftService
    {
        $this->app->instance(AiGateway::class, $gateway);

        return $this->app->make(NoteDraftService::class);
    }

    #[Test]
    public function aPracticeThatDidNotOptInGetsNothingEvenWithThePlatformFlagOn(): void
    {
        $gateway = new FakeAiGateway;
        $service = $this->service($gateway);

        $this->assertTrue($service->enabled());
        $this->assertFalse($service->enabledFor($this->org->id));
        $this->assertFalse($service->enabledFor(null));

        $this->expectException(AiDisabledException::class);
        try {
            $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        } finally {
            $this->assertSame(0, $gateway->calls, 'the provider is never called for a practice that did not opt in');
        }
    }

    #[Test]
    public function theSwitchIsPerPracticeAndAnotherPracticeStaysOff(): void
    {
        $other = $this->makeOrg('Druga AI');
        $this->optIn($this->org);
        $service = $this->service(new FakeAiGateway);

        $this->assertTrue($service->enabledFor($this->org->id));
        $this->assertFalse($service->enabledFor($other->id));

        $this->optIn($this->org, false);
        $this->assertFalse($service->enabledFor($this->org->id));
    }

    #[Test]
    public function thePlanEntitlementTakesThefeatureAwayFromAnOptedInPractice(): void
    {
        $this->optIn($this->org);
        $service = $this->service(new FakeAiGateway);
        $this->assertTrue($service->enabledFor($this->org->id));

        config(['plans.enabled' => true, 'plans.plans.basic.entitlements.ai_note_draft' => false]);
        $this->org->forceFill(['plan_code' => 'basic', 'subscription_ends_at' => now()->addDay()])->save();
        $this->assertFalse($service->enabledFor($this->org->id));

        config(['plans.plans.basic.entitlements.ai_note_draft' => true]);
        $this->assertTrue($service->enabledFor($this->org->id));
    }

    #[Test]
    public function theDailyLimitStopsTheNextRequestWithoutCallingTheProvider(): void
    {
        $this->optIn($this->org);
        config(['ai.note_draft.daily_limit_per_practice' => 2]);
        $gateway = new FakeAiGateway('Pas šepa.');
        $service = $this->service($gateway);

        $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        $this->assertSame(2, $gateway->calls);

        try {
            $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
            $this->fail('the third request must be refused');
        } catch (AiRateLimitedException $e) {
            $this->assertSame('daily', $e->reason);
            $this->assertNotSame('', $e->getMessage());
        }
        $this->assertSame(2, $gateway->calls);
        $this->assertSame(['requests' => 2, 'generated' => 2], array_intersect_key(app(AiUsageMeter::class)->today($this->org->id), ['requests' => 1, 'generated' => 1]));

        // another practice has its own counter
        $other = $this->makeOrg('Druga AI limit');
        $this->optIn($other);
        $service->draft('Pas šepa.', $this->uid, (string) $other->id);
        $this->assertSame(1, app(AiUsageMeter::class)->today($other->id)['requests']);
    }

    #[Test]
    public function theMinuteLimitPerUserAndPerPracticeRefusesTheBurst(): void
    {
        $this->optIn($this->org);
        config(['ai.note_draft.rate_limit_per_user_per_minute' => 2]);
        RateLimiter::clear('ai-note:u:'.$this->org->id.':'.$this->uid);
        $gateway = new FakeAiGateway('Pas šepa.');
        $service = $this->service($gateway);

        $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        try {
            $service->draft('Pas šepa.', $this->uid, (string) $this->org->id);
            $this->fail('burst must be refused');
        } catch (AiRateLimitedException $e) {
            $this->assertSame('minute', $e->reason);
            $this->assertGreaterThan(0, $e->retryAfterSeconds);
        }
        $this->assertSame(2, $gateway->calls);
        // a different user is not affected by the first user's limit
        $service->draft('Pas šepa.', (string) $this->makeUser('ai-limit-2@example.test')->id, (string) $this->org->id);
        $this->assertSame(3, $gateway->calls);
    }

    #[Test]
    public function countersTrackOutcomesAndTokensWithoutAnyText(): void
    {
        $this->optIn($this->org);
        $good = new class implements AiGateway
        {
            public function enabled(): bool
            {
                return true;
            }

            public function complete(string $system, string $user, int $maxTokens): AiCompletion
            {
                return new AiCompletion('Pas šepa.', 'fake', 'm', 120, 30);
            }
        };
        $this->service($good)->draft('Pas šepa. Zovite 061123456.', $this->uid, (string) $this->org->id);

        try {
            $this->service(new FakeAiGateway('Dijagnoza: ruptura.'))->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        } catch (AiGatewayException) {
        }

        $bad = new class implements AiGateway
        {
            public function enabled(): bool
            {
                return true;
            }

            public function complete(string $system, string $user, int $maxTokens): AiCompletion
            {
                throw new AiGatewayException('AI provajder nedostupan (HTTP 503).');
            }
        };
        try {
            $this->service($bad)->draft('Pas šepa.', $this->uid, (string) $this->org->id);
        } catch (AiGatewayException) {
        }

        $today = app(AiUsageMeter::class)->today($this->org->id);
        $this->assertSame(3, $today['requests']);
        $this->assertSame(1, $today['generated']);
        $this->assertSame(1, $today['rejected']);
        $this->assertSame(1, $today['failed']);
        $this->assertGreaterThanOrEqual(120, $today['input_tokens'], 'provider tokens are used when present');

        $row = (array) DB::table('ai_usage_daily')->where('organization_id', $this->org->id)->first();
        $this->assertSame(['id', 'organization_id', 'day', 'requests', 'generated', 'rejected', 'failed', 'input_chars', 'output_chars', 'input_tokens', 'output_tokens', 'created_at', 'updated_at'], array_keys($row));
        $this->assertStringNotContainsString('šepa', json_encode($row, JSON_UNESCAPED_UNICODE));

        // cost is only computed from a configured price; null by default (owner decision O-4)
        $this->assertNull(app(AiUsageMeter::class)->month($this->org->id)['cost']);
        config(['ai.note_draft.cost_per_million_tokens' => 10.0]);
        $this->assertNotNull(app(AiUsageMeter::class)->month($this->org->id)['cost']);
    }

    #[Test]
    public function theAuditTrailOfRefusalsAndFailuresCarriesNoText(): void
    {
        $this->optIn($this->org);
        config(['ai.note_draft.daily_limit_per_practice' => 1]);
        $service = $this->service(new FakeAiGateway('Pas šepa.'));
        $service->draft('Tajni sadržaj o psu Reksu. Zovite 061123456.', $this->uid, (string) $this->org->id, '55');
        try {
            $service->draft('Tajni sadržaj o psu Reksu.', $this->uid, (string) $this->org->id, '55');
        } catch (AiRateLimitedException) {
        }
        $service->setPracticeOptIn($this->org, true, $this->uid);

        $rows = DB::table('audit_logs')->where('event_type', 'like', 'ai.note_draft.%')->get();
        $events = $rows->pluck('event_type')->all();
        $this->assertContains('ai.note_draft.generated', $events);
        $this->assertContains('ai.note_draft.rate_limited', $events);
        $this->assertContains('ai.note_draft.practice_switch', $events);

        $dump = json_encode($rows->map(fn ($r) => json_decode((string) $r->metadata, true))->all(), JSON_UNESCAPED_UNICODE);
        foreach (['Tajni', 'Reks', '061123456', 'šepa'] as $content) {
            $this->assertStringNotContainsString($content, (string) $dump);
        }
    }
}
