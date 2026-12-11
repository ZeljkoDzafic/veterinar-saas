<?php

namespace Tests\Feature\Portal;

use App\Domain\Push\PushDeliveryException;
use App\Domain\Push\PushNotifier;
use App\Domain\Push\PushSender;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerDevice;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class PushNotifierTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Push');
        $this->owner = $this->makeOwner($this->org, 'p@example.test', 'Pero');
    }

    private function device(string $token): void
    {
        OwnerDevice::create(['organization_id' => $this->org->id, 'owner_id' => $this->owner->id, 'platform' => 'android', 'token' => $token, 'token_hash' => hash('sha256', $token), 'last_seen_at' => now()]);
    }

    #[Test]
    public function sendsANeutralMessageAndDropsTokensTheProviderRejects(): void
    {
        config(['push.enabled' => true]);
        $this->device('good-token-0123456789012');
        $this->device('dead-token-0123456789012');
        $sender = new class implements PushSender
        {
            public array $sent = [];

            public function send(string $token, string $platform, string $title, string $body, array $data = []): void
            {
                if (str_starts_with($token, 'dead')) {
                    throw PushDeliveryException::invalidToken();
                }
                $this->sent[] = [$title, $body];
            }
        };
        $this->app->instance(PushSender::class, $sender);

        $this->assertSame(1, app(PushNotifier::class)->notifyOwner($this->owner));
        $this->assertSame(1, OwnerDevice::query()->count());
        $this->assertStringNotContainsString('Pero', $sender->sent[0][1]);
    }

    #[Test]
    public function withoutTheFlagOrCredentialsNothingIsSent(): void
    {
        $this->device('good-token-0123456789012');
        config(['push.enabled' => false]);
        $this->assertSame(0, app(PushNotifier::class)->notifyOwner($this->owner));

        config(['push.enabled' => true, 'push.fcm.project_id' => null]);
        $this->assertFalse(app(PushNotifier::class)->canReach($this->owner));
    }
}
