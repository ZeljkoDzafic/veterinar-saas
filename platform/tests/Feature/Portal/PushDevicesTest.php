<?php

namespace Tests\Feature\Portal;

use App\Domain\Push\DeviceTokenService;
use App\Domain\Push\PushDeliveryException;
use App\Domain\Push\PushGateway;
use App\Domain\Push\PushMessage;
use App\Domain\Push\PushNotifier;
use App\Models\Organization;
use App\Models\Owner;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class PushDevicesTest extends TestCase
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

    private function bearer(): array
    {
        $t = $this->owner->createToken('t', ['portal', 'org:'.$this->org->id, 'owner:'.$this->owner->id])->plainTextToken;

        return ['Authorization' => 'Bearer '.$t, 'Accept' => 'application/json'];
    }

    #[Test]
    public function routesAre404WhileThePushFlagIsOff(): void
    {
        config(['push.enabled' => false]);
        $this->postJson('/api/portal/devices', ['token' => 'abc', 'platform' => 'android'], $this->bearer())->assertNotFound();
    }

    #[Test]
    public function registrationStoresAnEncryptedTokenOnceAndUnregisterRevokesIt(): void
    {
        config(['push.enabled' => true]);
        $h = $this->bearer();
        $this->postJson('/api/portal/devices', ['token' => 'fcm-secret-token', 'platform' => 'android'], $h)->assertNoContent();
        $this->postJson('/api/portal/devices', ['token' => 'fcm-secret-token', 'platform' => 'android'], $h)->assertNoContent();
        $this->postJson('/api/portal/devices', ['token' => 'x', 'platform' => 'windows'], $h)->assertStatus(422);

        $row = DB::table('owner_device_tokens')->first();
        $this->assertSame(1, DB::table('owner_device_tokens')->count());
        $this->assertStringNotContainsString('fcm-secret-token', $row->token_enc);
        $this->assertStringNotContainsString('fcm-secret-token', (string) json_encode(DB::table('audit_logs')->pluck('metadata')));

        $this->deleteJson('/api/portal/devices', ['token' => 'fcm-secret-token'], $h)->assertNoContent();
        $this->assertNotNull(DB::table('owner_device_tokens')->value('revoked_at'));
    }

    #[Test]
    public function notifierSendsANeutralMessageAndRevokesInvalidTokens(): void
    {
        config(['push.enabled' => true]);
        $svc = app(DeviceTokenService::class);
        $svc->register($this->owner, 'good-token', 'android');
        $svc->register($this->owner, 'dead-token', 'ios');

        $gateway = new class implements PushGateway
        {
            public array $messages = [];

            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $token, string $platform, PushMessage $message): void
            {
                if ($token === 'dead-token') {
                    throw PushDeliveryException::invalidToken();
                }
                $this->messages[] = $message;
            }
        };
        $this->app->instance(PushGateway::class, $gateway);

        $this->assertSame(1, app(PushNotifier::class)->notifyOwner($this->owner));
        $this->assertCount(1, $svc->activeTokens($this->owner));
        $body = $gateway->messages[0]->body;
        $this->assertStringNotContainsString($this->owner->first_name, $body);
    }

    #[Test]
    public function withoutCredentialsNothingIsSentAndTheNullGatewayIsBound(): void
    {
        config(['push.enabled' => true, 'push.fcm.project_id' => null]);
        $this->assertFalse(app(PushGateway::class)->isConfigured());
        $this->assertSame(0, app(PushNotifier::class)->notifyOwner($this->owner));
    }
}
