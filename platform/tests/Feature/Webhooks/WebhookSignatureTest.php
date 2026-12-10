<?php

namespace Tests\Feature\Webhooks;

use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** A-08 (AUDIT S11): every webhook verifies its signature, fails closed when unconfigured. */
class WebhookSignatureTest extends TestCase
{
    use UsesRlsRole;

    private int $ownerId;

    protected function setUp(): void
    {
        parent::setUp();
        $org = Organization::factory()->create();
        $this->ownerId = DB::table('owners')->insertGetId([
            'organization_id' => $org->id, 'first_name' => 'Vlasnik', 'last_name' => 'Kanala', 'phone' => '38761555666',
            'preferences' => json_encode(['sms_opt_in' => true, 'whatsapp_opt_in' => true]), 'created_at' => now(), 'updated_at' => now(),
        ]);

        config([
            'services.stripe.webhook_secret' => 'whsec_test',
            'services.whatsapp.verify_token' => 'verify-me', 'services.whatsapp.app_secret' => 'wa-secret',
            'services.viber.auth_token' => 'viber-token',
            'services.sms.webhook_secret' => 'sms-secret',
            'services.paypal' => ['webhook_id' => 'WH-1', 'client_id' => 'cid', 'client_secret' => 'sec', 'base_url' => 'https://paypal.example.test'],
        ]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function optIn(string $channel): mixed
    {
        $prefs = json_decode($this->asOwner(fn () => DB::table('owners')->where('id', $this->ownerId)->value('preferences')), true);

        return $prefs["{$channel}_opt_in"] ?? null;
    }

    /** @return array<string, array{string, string}> */
    public static function endpoints(): array
    {
        return [
            'stripe' => ['/api/webhooks/payments/stripe', 'services.stripe.webhook_secret'],
            'whatsapp' => ['/api/webhooks/messaging/whatsapp', 'services.whatsapp.app_secret'],
            'viber' => ['/api/webhooks/messaging/viber', 'services.viber.auth_token'],
            'sms' => ['/api/webhooks/messaging/sms', 'services.sms.webhook_secret'],
            'paypal' => ['/api/webhooks/payments/paypal', 'services.paypal.webhook_id'],
        ];
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function endpointRefusesWhileItsSecretIsNotConfigured(string $uri, string $configKey): void
    {
        config([$configKey => null]);

        $this->postJson($uri, ['event_type' => 'x', 'event' => 'x'])->assertStatus(503);
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function unsignedRequestIsRejected(string $uri): void
    {
        Http::fake(['*' => Http::response(['verification_status' => 'FAILURE', 'access_token' => 't'], 200)]);

        $status = $this->postJson($uri, ['event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'event' => 'message'])->getStatusCode();

        $this->assertContains($status, [400, 401, 403], "unsigned POST to {$uri} must not be accepted (got {$status})");
    }

    #[Test]
    public function stripeAcceptsAValidSignatureAndRejectsATamperedBody(): void
    {
        $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'customer.created', 'data' => ['object' => []]]);
        $t = time();
        $sig = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_test');

        $this->call('POST', '/api/webhooks/payments/stripe', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();
        $this->call('POST', '/api/webhooks/payments/stripe', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload.' ')->assertStatus(400);
    }

    #[Test]
    public function whatsappOptOutRequiresAValidMetaSignature(): void
    {
        $body = json_encode(['entry' => [['changes' => [['field' => 'messages', 'value' => ['messages' => [['from' => '38761555666', 'type' => 'text', 'text' => ['body' => 'STOP']]]]]]]]]);

        $this->call('POST', '/api/webhooks/messaging/whatsapp', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256=deadbeef', 'CONTENT_TYPE' => 'application/json'], $body)->assertForbidden();
        $this->assertTrue($this->optIn('whatsapp'), 'forged request must not change opt-in state');

        $good = 'sha256='.hash_hmac('sha256', $body, 'wa-secret');
        $this->call('POST', '/api/webhooks/messaging/whatsapp', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => $good, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertFalse($this->optIn('whatsapp'));
    }

    #[Test]
    public function whatsappSubscriptionHandshakeChecksTheVerifyToken(): void
    {
        $this->get('/api/webhooks/messaging/whatsapp?hub_mode=subscribe&hub_verify_token=verify-me&hub_challenge=12345')->assertOk()->assertSee('12345');
        $this->get('/api/webhooks/messaging/whatsapp?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=12345')->assertForbidden();
    }

    #[Test]
    public function viberRequiresTheContentSignature(): void
    {
        $body = json_encode(['event' => 'subscribed', 'user' => ['id' => 'u1']]);
        $sig = hash_hmac('sha256', $body, 'viber-token');

        $this->call('POST', '/api/webhooks/messaging/viber', [], [], [], ['HTTP_X_VIBER_CONTENT_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->call('POST', '/api/webhooks/messaging/viber', [], [], [], ['HTTP_X_VIBER_CONTENT_SIGNATURE' => 'bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertForbidden();
    }

    #[Test]
    public function smsOptOutRequiresTheSharedSecretSignature(): void
    {
        $body = json_encode(['from' => '38761555666', 'to' => '1', 'text' => 'STOP']);

        $this->call('POST', '/api/webhooks/messaging/sms', [], [], [], ['HTTP_X_SIGNATURE' => 'forged', 'CONTENT_TYPE' => 'application/json'], $body)->assertForbidden();
        $this->assertTrue($this->optIn('sms'));

        $this->call('POST', '/api/webhooks/messaging/sms', [], [], [], ['HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, 'sms-secret'), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertFalse($this->optIn('sms'));
    }

    #[Test]
    public function paypalDelegatesVerificationAndFailsClosed(): void
    {
        $event = ['event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => ['id' => 'CAP-1', 'custom_id' => '0']];
        $headers = ['Paypal-Transmission-Id' => 't', 'Paypal-Transmission-Time' => 'now', 'Paypal-Cert-Url' => 'https://x', 'Paypal-Auth-Algo' => 'SHA256withRSA', 'Paypal-Transmission-Sig' => 's'];

        $answer = 'SUCCESS';
        Http::fake(function ($request) use (&$answer) {
            if ($answer === 'DOWN') {
                return Http::response('down', 500);
            }

            return str_contains($request->url(), 'oauth2/token')
                ? Http::response(['access_token' => 'tok'], 200)
                : Http::response(['verification_status' => $answer], 200);
        });

        $this->postJson('/api/webhooks/payments/paypal', $event, $headers)->assertOk();

        $answer = 'FAILURE';
        $this->postJson('/api/webhooks/payments/paypal', $event, $headers)->assertStatus(400);

        $answer = 'DOWN';
        $this->postJson('/api/webhooks/payments/paypal', $event, $headers)->assertStatus(400);
    }

    #[Test]
    public function webhookRoutesAcceptOnlyTheirMethods(): void
    {
        $this->get('/api/webhooks/messaging/viber')->assertStatus(405);
        $this->get('/api/webhooks/payments/stripe')->assertStatus(405);
    }
}
