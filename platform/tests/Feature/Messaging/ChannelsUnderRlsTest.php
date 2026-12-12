<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Domain\Messaging\OtpDeliveryChain;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 008 AS THE UNPRIVILEGED RUNTIME ROLE: tenant isolation of links/tokens and the system-scope paths. */
class ChannelsUnderRlsTest extends TestCase
{
    use PortFixtures, UsesRlsRole;

    private int $orgA;

    private int $orgB;

    private int $ownerA;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['tg.example.test/*' => Http::response(['ok' => true], 200)]);
        config(['messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'tg-token', 'bot_username' => 'moj_bot', 'webhook_secret' => 'whsec', 'api_base' => 'https://tg.example.test', 'timeout' => 5]]);

        $this->orgA = $this->makeOrg('A')->id;
        $this->orgB = $this->makeOrg('B')->id;
        $this->ownerA = $this->makeOwner(Organization::find($this->orgA), 'a@example.test')->id;
        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    #[Test]
    public function tokenIssueLinkAndStopWorkThroughTheWebhookAndStaySeparatePerPractice(): void
    {
        // Staff of practice A (org context) hand out the link.
        $this->setDbContext($this->orgA);
        $owner = Owner::query()->findOrFail($this->ownerA);
        $token = app(ChannelLinkService::class)->issueToken($owner, 'telegram', null);

        // The webhook has no context at all: it must find the token in the system scope only after the signature check.
        $this->setDbContext(null);
        $this->postJson('/api/webhooks/channels/telegram', ['update_id' => 1, 'message' => ['chat' => ['id' => 4711, 'type' => 'private'], 'text' => "/start {$token}", 'date' => now()->getTimestamp()]], ['X-Telegram-Bot-Api-Secret-Token' => 'whsec'])->assertOk();

        $this->setDbContext($this->orgA);
        $this->assertSame(1, OwnerChannelLink::query()->count());
        $this->assertTrue((bool) (Owner::query()->find($this->ownerA)->preferences['consent_channels']['telegram'] ?? false));

        $this->setDbContext($this->orgB);
        $this->assertSame(0, OwnerChannelLink::query()->count(), 'practice B must not see practice A links');
        $this->assertSame(0, DB::table('owner_channel_link_tokens')->count());

        $this->setDbContext(null);
        $this->assertSame(0, OwnerChannelLink::query()->count(), 'no context, no rows');
        $this->assertSame(0, DB::table('channel_webhook_events')->count(), 'the idempotency ledger is system-only');

        // STOP arrives without context as well.
        $this->postJson('/api/webhooks/channels/telegram', ['update_id' => 2, 'message' => ['chat' => ['id' => 4711, 'type' => 'private'], 'text' => 'STOP', 'date' => now()->getTimestamp()]], ['X-Telegram-Bot-Api-Secret-Token' => 'whsec'])->assertOk();
        $this->setDbContext($this->orgA);
        $this->assertSame('stopped', OwnerChannelLink::query()->first()->status);
    }

    #[Test]
    public function theOtpChainReadsTheLinkInTheSystemScopeWithoutAnyTenantContext(): void
    {
        $this->asOwner(fn () => OwnerChannelLink::query()->withoutGlobalScopes()->create([
            'organization_id' => $this->orgA, 'owner_id' => $this->ownerA, 'channel' => 'telegram',
            'external_id' => '4711', 'external_hash' => OwnerChannelLink::hashExternal('telegram', '4711'), 'status' => 'active', 'linked_at' => now(),
        ]));

        $result = app(OtpDeliveryChain::class)->deliver([$this->ownerA], '123456');

        $this->assertSame('telegram', $result->channel);
        Http::assertSent(fn ($r) => $r['chat_id'] === '4711' && str_contains($r['text'], '123456'));
    }

    #[Test]
    public function aStaffCannotForgeALinkForAnotherPractice(): void
    {
        $this->setDbContext($this->orgB);

        $this->expectException(QueryException::class);
        OwnerChannelLink::query()->withoutGlobalScopes()->create([
            'organization_id' => $this->orgA, 'owner_id' => $this->ownerA, 'channel' => 'telegram',
            'external_id' => '1', 'external_hash' => str_repeat('a', 64), 'status' => 'active', 'linked_at' => now(),
        ]);
    }
}
