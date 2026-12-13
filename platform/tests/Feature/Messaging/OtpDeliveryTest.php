<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 008: the login code over the real channel adapters (HTTP faked), enumeration safety, audit without the number. */
class OtpDeliveryTest extends TestCase
{
    use PortFixtures;

    private const PHONE = '+38761555123';

    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');
        config([
            'messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'tg-token', 'bot_username' => 'moj_bot', 'webhook_secret' => 'whsec', 'api_base' => 'https://tg.example.test', 'timeout' => 5],
            'messaging.channels.viber' => ['enabled' => true, 'auth_token' => 'vb-token', 'bot_uri' => 'mojvet', 'sender_name' => 'Ambulanta', 'api_base' => 'https://vb.example.test/pa', 'timeout' => 5],
        ]);
        $this->owner = $this->makeOwner($this->makeOrg('Ambulanta O'), 'o@example.test', 'Olja');
        $this->owner->forceFill(['phone' => self::PHONE])->save();
    }

    private function link(string $channel, string $externalId): void
    {
        OwnerChannelLink::query()->withoutGlobalScopes()->create([
            'organization_id' => $this->owner->organization_id, 'owner_id' => $this->owner->id, 'channel' => $channel,
            'external_id' => $externalId, 'external_hash' => OwnerChannelLink::hashExternal($channel, $externalId),
            'status' => 'active', 'linked_at' => now(),
        ]);
    }

    private function sendCode(string $phone = self::PHONE)
    {
        return $this->postJson('/api/portal/auth/otp/send', ['phone' => $phone]);
    }

    private function audit(string $event): array
    {
        return DB::table('audit_logs')->where('event_type', $event)->get()->map(fn ($r) => json_decode($r->metadata, true))->all();
    }

    #[Test]
    public function registrationUsesConfiguredMailChannelAndSharesPhoneBudget(): void
    {
        Http::fake();
        Mail::fake();
        config(['messaging.order.otp' => ['mail'], 'messaging.channels.mail.enabled_otp' => true, 'portal.otp.daily_limit_per_phone' => 1]);

        $this->post('/moj-portal/registracija/kod', ['email' => 'o@example.test'])->assertRedirect('/moj-portal/prijava/kod');
        Mail::assertSentCount(1);
        $this->assertSame('mail', $this->audit('portal.otp_sent')[0]['channel']);
        $this->post('/moj-portal/prijava', ['phone' => self::PHONE])->assertSessionHasErrors('phone');
    }

    #[Test]
    public function theCodeGoesToTheLinkedTelegramChatAndNothingElse(): void
    {
        $this->link('telegram', '555001');
        Http::fake(['tg.example.test/*' => Http::response(['ok' => true], 200)]);
        $this->app->instance(SmsGateway::class, new class implements SmsGateway
        {
            public function send(string $to, string $text): void
            {
                throw new \LogicException('SMS must not be used');
            }
        });

        $this->sendCode()->assertOk();

        Http::assertSent(fn ($r) => str_contains($r->url(), '/bottg-token/sendMessage') && $r['chat_id'] === '555001' && preg_match('/\d{6}/', $r['text']) === 1);
        Http::assertSentCount(1);
        $this->assertSame([['owner_id' => $this->owner->id, 'channel' => 'telegram']], $this->audit('portal.otp_sent'));
    }

    #[Test]
    public function telegramDownFallsBackToViberAndThenTheAuditShowsWhichOneCarriedIt(): void
    {
        $this->link('telegram', '555001');
        $this->link('viber', 'vb-user-1');
        Http::fake([
            'tg.example.test/*' => Http::response(['ok' => false], 500),
            'vb.example.test/*' => Http::response(['status' => 0], 200),
        ]);

        $this->sendCode()->assertOk();

        Http::assertSent(fn ($r) => str_contains($r->url(), 'vb.example.test') && $r['receiver'] === 'vb-user-1');
        $this->assertSame('viber', $this->audit('portal.otp_sent')[0]['channel']);
    }

    #[Test]
    public function withNoReachableChannelTheAnswerIsGenericAndTheAuditHasNoPhoneNumber(): void
    {
        Http::fake();
        $known = $this->sendCode();
        $unknown = $this->sendCode('+38700000000');

        $this->assertSame($known->getContent(), $unknown->getContent());
        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        Http::assertNothingSent();

        $rows = DB::table('audit_logs')->where('event_type', 'portal.otp_undeliverable')->get();
        $this->assertCount(1, $rows, 'only the known number is audited; unknown numbers leave no trace');
        $this->assertStringNotContainsString('38761555123', $rows[0]->metadata);
        $this->assertStringNotContainsString('555123', (string) json_encode($rows[0]));
    }

    #[Test]
    public function smsIsNotUsedWhileItsFlagIsOffAndEmailNeedsItsOwnFlag(): void
    {
        Http::fake();
        Mail::fake();
        $sms = new class implements SmsGateway
        {
            public int $calls = 0;

            public function send(string $to, string $text): void
            {
                $this->calls++;
            }
        };
        $this->app->instance(SmsGateway::class, $sms);
        config(['services.sms.driver' => 'infobip']);

        $this->sendCode()->assertOk();

        $this->assertSame(0, $sms->calls);
        Mail::assertNothingSent();
        $this->assertCount(1, $this->audit('portal.otp_undeliverable'));
    }

    #[Test]
    public function smsIsTheLastChannelWhenItIsSwitchedOn(): void
    {
        $this->link('viber', 'vb-user-1');
        config(['messaging.channels.sms.enabled' => true, 'services.sms.driver' => 'infobip', 'services.sms.infobip' => ['base_url' => 'https://sms.example.test', 'api_key' => 'k', 'sender' => 'MojVeterinar']]);
        Http::fake(['vb.example.test/*' => Http::sequence()->push(['status' => 0])->push(['status' => 6]), 'sms.example.test/*' => Http::response([], 200)]);

        $this->sendCode()->assertOk();
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'sms.example.test'));

        // Viber now refuses: SMS (switched on) carries the code.
        Cache::flush();
        RateLimiter::clear('portal_otp:'.hash('sha256', self::PHONE));
        $this->sendCode()->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sms.example.test'));
    }

    #[Test]
    public function aFirstTimeOwnerWithoutAChannelGetsMailWhenThatFallbackIsOn(): void
    {
        Http::fake();
        Mail::fake();
        config(['messaging.channels.mail.enabled_otp' => true]);

        $this->sendCode()->assertOk();

        Mail::assertSentCount(1);
        $this->assertSame('mail', $this->audit('portal.otp_sent')[0]['channel']);
    }

    #[Test]
    public function aStoppedChannelIsNotUsedAgain(): void
    {
        $this->link('telegram', '555001');
        app(ChannelLinkService::class)->stop('telegram', '555001');
        Http::fake();

        $this->sendCode()->assertOk();

        Http::assertNothingSent();
    }

    #[Test]
    public function theChatIdIsEncryptedAtRestAndNeverInTheAuditTrail(): void
    {
        $this->link('telegram', '555001');
        Http::fake(['tg.example.test/*' => Http::response(['ok' => true], 200)]);
        $this->sendCode()->assertOk();

        $raw = DB::table('owner_channel_links')->first();
        $this->assertStringNotContainsString('555001', $raw->external_id);
        $this->assertStringNotContainsString('555001', DB::table('audit_logs')->pluck('metadata')->implode(' '));
    }
}
