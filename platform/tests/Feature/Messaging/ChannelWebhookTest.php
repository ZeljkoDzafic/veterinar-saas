<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ChannelConsent;
use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Domain\Privacy\OwnerAnonymizer;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 008: link by one-time token, STOP, signature, replay, fail-closed when not configured. */
class ChannelWebhookTest extends TestCase
{
    use PortFixtures;

    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config([
            'messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'tg-token', 'bot_username' => 'moj_bot', 'webhook_secret' => 'whsec', 'api_base' => 'https://tg.example.test', 'timeout' => 5],
            'messaging.channels.viber' => ['enabled' => true, 'auth_token' => 'vb-token', 'bot_uri' => 'mojvet', 'sender_name' => 'Ambulanta', 'api_base' => 'https://vb.example.test/pa', 'timeout' => 5],
            'messaging.channels.whatsapp' => ['enabled' => true, 'access_token' => 'wa-token', 'phone_number_id' => '1001', 'business_number' => '+38761000000', 'app_secret' => 'wa-secret', 'verify_token' => 'wa-verify', 'templates' => ['otp' => 'otp_tpl', 'reminder' => 'rem_tpl'], 'graph_base' => 'https://wa.example.test/v21.0', 'timeout' => 5],
        ]);
        $this->owner = $this->makeOwner($this->makeOrg('Ambulanta W'), 'w@example.test', 'Vera');
    }

    private function token(string $channel): string
    {
        return app(ChannelLinkService::class)->issueToken($this->owner, $channel, null);
    }

    /** @param array<string, mixed> $body */
    private function telegram(array $body, ?string $secret = 'whsec')
    {
        return $this->postJson('/api/webhooks/channels/telegram', $body, $secret === null ? [] : ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    private function tgMessage(int $updateId, string $text, ?int $date = null): array
    {
        return ['update_id' => $updateId, 'message' => ['chat' => ['id' => 777, 'type' => 'private'], 'text' => $text, 'date' => $date ?? now()->getTimestamp()]];
    }

    private function link(string $channel = 'telegram'): ?OwnerChannelLink
    {
        return OwnerChannelLink::query()->withoutGlobalScopes()->where('owner_id', $this->owner->id)->where('channel', $channel)->first();
    }

    #[Test]
    public function aWrongOrMissingSecretIsRejectedBeforeAnythingHappens(): void
    {
        $token = $this->token('telegram');

        $this->telegram($this->tgMessage(1, "/start {$token}"), 'wrong')->assertUnauthorized();
        $this->telegram($this->tgMessage(2, "/start {$token}"), null)->assertUnauthorized();

        $this->assertNull($this->link());
        $this->assertSame(0, DB::table('channel_webhook_events')->count());
        Http::assertNothingSent();
    }

    #[Test]
    public function anUnconfiguredChannelAnswers404AndDoesNotRevealItself(): void
    {
        config(['messaging.channels.telegram.bot_token' => '']);

        $this->telegram($this->tgMessage(1, '/start x'))->assertNotFound();
    }

    #[Test]
    public function theOneTimeTokenLinksTheChatRecordsConsentAndConfirms(): void
    {
        $token = $this->token('telegram');

        $this->telegram($this->tgMessage(10, "/start {$token}"))->assertOk();

        $link = $this->link();
        $this->assertSame('777', $link->external_id);
        $this->assertSame('active', $link->status);
        $this->assertTrue(ChannelConsent::get($this->owner->refresh(), 'telegram'));
        $this->assertSame('telegram_link', $this->owner->preferences['consent_channels_meta']['telegram']['source']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && $r['chat_id'] === '777');
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'owner.channel_linked')->count());
    }

    #[Test]
    public function aTokenWorksOnceAndAnExpiredOneNeverLinks(): void
    {
        $token = $this->token('telegram');
        $this->telegram($this->tgMessage(10, "/start {$token}"))->assertOk();
        $this->link()->forceFill(['external_id' => 'x', 'status' => 'stopped'])->save();

        $this->telegram($this->tgMessage(11, "/start {$token}"))->assertOk();
        $this->assertSame('stopped', $this->link()->status, 'a used token must not re-link');

        $expired = $this->token('telegram');
        $this->travel(2)->hours();
        $this->telegram($this->tgMessage(12, "/start {$expired}", now()->getTimestamp()))->assertOk();
        $this->assertSame('stopped', $this->link()->status);
    }

    #[Test]
    public function aTokenIssuedForAnotherChannelDoesNotLinkThisOne(): void
    {
        $viberToken = $this->token('viber');

        $this->telegram($this->tgMessage(10, "/start {$viberToken}"))->assertOk();

        $this->assertNull($this->link('telegram'));
    }

    #[Test]
    public function aReplayedUpdateIsProcessedOnce(): void
    {
        $token = $this->token('telegram');
        $body = $this->tgMessage(10, "/start {$token}");

        $this->telegram($body)->assertOk();
        $this->link()->forceFill(['status' => 'stopped'])->save();
        $this->telegram($body)->assertOk(); // identical delivery (provider retry or replay)

        $this->assertSame('stopped', $this->link()->status);
        $this->assertSame(1, DB::table('channel_webhook_events')->where('event_id', 'tg:10')->count());
    }

    #[Test]
    public function aLateLinkMessageIsDroppedButAStopIsAlwaysHonoured(): void
    {
        $token = $this->token('telegram');
        $this->telegram($this->tgMessage(10, "/start {$token}", now()->subHour()->getTimestamp()))->assertOk();
        $this->assertNull($this->link(), 'a LINK older than the replay window is ignored');

        $token2 = $this->token('telegram');
        $this->telegram($this->tgMessage(11, "/start {$token2}"))->assertOk();
        $this->telegram($this->tgMessage(12, 'STOP', now()->subDay()->getTimestamp()))->assertOk();
        $this->assertSame('stopped', $this->link()->status);
    }

    #[Test]
    public function stopWithdrawsTheConsentStopsTheLinkAndAnswersTheSameForStrangers(): void
    {
        $token = $this->token('telegram');
        $this->telegram($this->tgMessage(10, "/start {$token}"))->assertOk();

        $this->telegram($this->tgMessage(11, 'stop'))->assertOk();

        $this->assertSame('stopped', $this->link()->status);
        $this->assertSame('stop_command', $this->link()->stopped_reason);
        $this->assertFalse(ChannelConsent::get($this->owner->refresh(), 'telegram'));
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'owner.channel_stopped')->count());

        // A stranger's STOP: same reply, nothing changes.
        Http::fake();
        $stranger = $this->tgMessage(12, 'STOP');
        $stranger['message']['chat']['id'] = 999;
        $this->telegram($stranger)->assertOk();
        Http::assertSent(fn ($r) => $r['chat_id'] === '999');
    }

    #[Test]
    public function theUserBlockingTheBotIsTreatedAsStop(): void
    {
        $token = $this->token('telegram');
        $this->telegram($this->tgMessage(10, "/start {$token}"))->assertOk();

        $this->telegram(['update_id' => 11, 'my_chat_member' => ['chat' => ['id' => 777], 'new_chat_member' => ['status' => 'kicked']]])->assertOk();

        $this->assertSame('stopped', $this->link()->status);
    }

    #[Test]
    public function viberUsesTheContentSignatureAndTheConversationContextAsToken(): void
    {
        $token = $this->token('viber');
        $body = json_encode(['event' => 'conversation_started', 'timestamp' => now()->getTimestamp() * 1000, 'message_token' => 4242, 'user' => ['id' => 'vb-user'], 'context' => $token]);

        $this->call('POST', '/api/webhooks/channels/viber', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_VIBER_CONTENT_SIGNATURE' => 'bad'], $body)->assertUnauthorized();
        $this->assertNull($this->link('viber'));

        $sig = hash_hmac('sha256', $body, 'vb-token');
        $this->call('POST', '/api/webhooks/channels/viber', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_VIBER_CONTENT_SIGNATURE' => $sig], $body)->assertOk();

        $this->assertSame('vb-user', $this->link('viber')->external_id);
        $this->assertTrue(ChannelConsent::get($this->owner->refresh(), 'viber'));
    }

    #[Test]
    public function viberUnsubscribeIsStop(): void
    {
        $token = $this->token('viber');
        $link = json_encode(['event' => 'conversation_started', 'timestamp' => now()->getTimestamp() * 1000, 'message_token' => 1, 'user' => ['id' => 'vb-user'], 'context' => $token]);
        $unsub = json_encode(['event' => 'unsubscribed', 'timestamp' => now()->getTimestamp() * 1000, 'message_token' => 2, 'user_id' => 'vb-user']);

        foreach ([$link, $unsub] as $body) {
            $this->call('POST', '/api/webhooks/channels/viber', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_VIBER_CONTENT_SIGNATURE' => hash_hmac('sha256', $body, 'vb-token')], $body)->assertOk();
        }

        $this->assertSame('stopped', $this->link('viber')->status);
        $this->assertFalse(ChannelConsent::get($this->owner->refresh(), 'viber'));
    }

    #[Test]
    public function whatsappHandshakeSignatureAndStop(): void
    {
        $this->get('/api/webhooks/channels/whatsapp?hub_mode=subscribe&hub_verify_token=nope&hub_challenge=abc')->assertForbidden();
        $this->get('/api/webhooks/channels/whatsapp?hub_mode=subscribe&hub_verify_token=wa-verify&hub_challenge=abc')->assertOk()->assertSee('abc');

        $token = $this->token('whatsapp');
        $payload = fn (string $id, string $text) => json_encode(['entry' => [['changes' => [['field' => 'messages', 'value' => ['messages' => [['id' => $id, 'from' => '38761999888', 'type' => 'text', 'timestamp' => (string) now()->getTimestamp(), 'text' => ['body' => $text]]]]]]]]]);
        $post = fn (string $body, string $sig) => $this->call('POST', '/api/webhooks/channels/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $body);

        $linkBody = $payload('wamid.1', "Moj kod {$token}");
        $post($linkBody, 'sha256=bad')->assertUnauthorized();
        $this->assertNull($this->link('whatsapp'));

        $post($linkBody, 'sha256='.hash_hmac('sha256', $linkBody, 'wa-secret'))->assertOk();
        $this->assertSame('38761999888', $this->link('whatsapp')->external_id);

        $stopBody = $payload('wamid.2', 'STOP');
        $post($stopBody, 'sha256='.hash_hmac('sha256', $stopBody, 'wa-secret'))->assertOk();
        $this->assertSame('stopped', $this->link('whatsapp')->status);
        $this->assertFalse(ChannelConsent::get($this->owner->refresh(), 'whatsapp'));
    }

    #[Test]
    public function anonymisingTheOwnerDeletesLinksAndPendingTokens(): void
    {
        $token = $this->token('telegram');
        $this->telegram($this->tgMessage(10, "/start {$token}"))->assertOk();
        $this->token('viber');
        $this->owner->forceFill(['email' => 'w@example.test'])->save();

        app(OwnerAnonymizer::class)->anonymizeByEmail('w@example.test');

        $this->assertSame(0, OwnerChannelLink::query()->withoutGlobalScopes()->count());
        $this->assertSame(0, DB::table('owner_channel_link_tokens')->count());
    }

    #[Test]
    public function theLegacyPhoneBasedStopAlsoWithdrawsTheCascadeConsent(): void
    {
        config(['services.sms.webhook_secret' => 'sms-secret']);
        $this->owner->forceFill(['phone' => '+38761222333', 'preferences' => ['consent_channels' => ['sms' => true]]])->save();
        $body = json_encode(['from' => '+38761222333', 'text' => 'STOP']);

        $this->call('POST', '/api/webhooks/messaging/sms', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, 'sms-secret')], $body)->assertOk();

        $this->assertFalse(ChannelConsent::get($this->owner->refresh(), 'sms'));
    }
}
