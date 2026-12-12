<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ChannelConsent;
use App\Domain\Messaging\ChannelDispatcher;
use App\Domain\Messaging\ChannelNotConfigured;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Channels\SmsChannel;
use App\Domain\Messaging\ChannelSettings;
use App\Domain\Messaging\DeliveryResult;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Owner;
use App\Support\Sms\SmsGateway;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeChannel;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 008: order, fallback, availability, consent, practice switch, optional SMS. */
class ChannelCascadeTest extends TestCase
{
    use PortFixtures;

    private Owner $owner;

    /** @var array<string, FakeChannel> */
    private array $fakes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner($this->makeOrg('Ambulanta K'), 'k@example.test', 'Kaja');
        $registry = app(ChannelRegistry::class);
        foreach (['telegram', 'viber', 'whatsapp', 'sms', 'mail'] as $key) {
            $this->fakes[$key] = new FakeChannel($key);
            $registry->use($key, $this->fakes[$key]);
        }
        config(['messaging.order.otp' => ['telegram', 'viber', 'whatsapp', 'sms', 'mail']]);
    }

    private function deliver(Purpose $purpose = Purpose::Otp): DeliveryResult
    {
        return app(ChannelDispatcher::class)->deliver(
            [$this->owner->refresh()],
            $purpose,
            fn () => new OutboundMessage($purpose, 'neutral text', 'subject', 'sr', ['123456']),
        );
    }

    #[Test]
    public function theFirstAvailableChannelInTheConfiguredOrderCarriesTheMessage(): void
    {
        $result = $this->deliver();

        $this->assertSame('telegram', $result->channel);
        $this->assertCount(1, $this->fakes['telegram']->sent);
        $this->assertSame([], $this->fakes['viber']->sent);
    }

    #[Test]
    public function theOrderIsConfigurable(): void
    {
        config(['messaging.order.otp' => ['whatsapp', 'telegram']]);

        $this->assertSame('whatsapp', $this->deliver()->channel);
    }

    #[Test]
    public function channelsThatAreOffOrNotReachableAreSkipped(): void
    {
        $this->fakes['telegram']->available = false;      // flag off / no credentials
        $this->fakes['viber']->address = null;            // owner never linked Viber

        $this->assertSame('whatsapp', $this->deliver()->channel);
    }

    #[Test]
    public function aFailingChannelFallsThroughToTheNextOne(): void
    {
        $this->fakes['telegram']->fails = true;
        $this->fakes['viber']->fails = true;

        $result = $this->deliver();

        $this->assertSame('whatsapp', $result->channel);
        $this->assertSame(['telegram', 'viber', 'whatsapp'], array_column($result->attempts, 'channel'));
        $this->assertSame([false, false, true], array_column($result->attempts, 'ok'));
    }

    #[Test]
    public function noReachableChannelGivesAnEmptyResultAndSendsNothing(): void
    {
        foreach ($this->fakes as $fake) {
            $fake->available = false;
        }

        $result = $this->deliver();

        $this->assertFalse($result->delivered());
        $this->assertTrue($result->noChannel());
        foreach ($this->fakes as $fake) {
            $this->assertSame([], $fake->sent);
        }
    }

    #[Test]
    public function everyChannelFailingIsReportedAsAllFailedNotAsNoChannel(): void
    {
        foreach ($this->fakes as $fake) {
            $fake->fails = true;
        }

        $result = $this->deliver();

        $this->assertTrue($result->allFailed());
        $this->assertFalse($result->noChannel());
    }

    #[Test]
    public function aPracticeCanSwitchAChannelOffForItselfOnly(): void
    {
        app(ChannelSettings::class)->set((int) $this->owner->organization_id, 'telegram', false);

        $this->assertSame('viber', $this->deliver()->channel);

        $other = $this->makeOwner($this->makeOrg('Druga'), 'o@example.test');
        $result = app(ChannelDispatcher::class)->deliver([$other], Purpose::Otp, fn () => new OutboundMessage(Purpose::Otp, 't', 's', 'sr'));
        $this->assertSame('telegram', $result->channel);
    }

    #[Test]
    public function anExplicitWithdrawalBlocksAChannelEvenForALoginCode(): void
    {
        ChannelConsent::set($this->owner, 'telegram', false, 'test');

        $this->assertSame('viber', $this->deliver()->channel);
    }

    #[Test]
    public function remindersNeedAnExplicitOptInOnEveryChannelExceptEmail(): void
    {
        config(['messaging.order.reminder' => ['telegram', 'sms', 'mail']]);
        $dispatcher = app(ChannelDispatcher::class);
        $keys = fn () => array_map(fn ($c) => $c['channel']->key(), $dispatcher->candidates([$this->owner->refresh()], Purpose::Reminder));

        $this->assertSame(['mail'], $keys());

        ChannelConsent::set($this->owner, 'sms', true, 'test');
        $this->assertSame(['sms', 'mail'], $keys());

        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        ChannelConsent::set($this->owner, 'mail', false, 'test');
        $this->assertSame(['telegram', 'sms'], $keys());
    }

    #[Test]
    public function smsIsOptionalAndOffByDefaultEvenWithAGatewayAndOtherChannelsDown(): void
    {
        // Real SmsChannel, real flag: default OFF means nothing is sent, however the rest of the chain behaves.
        app(ChannelRegistry::class)->use('sms', new SmsChannel);
        $gateway = new class implements SmsGateway
        {
            public int $calls = 0;

            public function send(string $to, string $text): void
            {
                $this->calls++;
            }
        };
        $this->app->instance(SmsGateway::class, $gateway);
        foreach (['telegram', 'viber', 'whatsapp', 'mail'] as $key) {
            $this->fakes[$key]->available = false;
        }

        $this->assertFalse(config('messaging.channels.sms.enabled'), 'SMS_ENABLED must default to off');
        $this->assertTrue($this->deliver()->noChannel());
        $this->assertSame(0, $gateway->calls);

        config(['messaging.channels.sms.enabled' => true]);
        $this->assertSame('sms', $this->deliver()->channel);
        $this->assertSame(1, $gateway->calls);
    }

    #[Test]
    public function smsStaysOffWithoutAGatewayEvenWhenTheFlagIsOn(): void
    {
        app(ChannelRegistry::class)->use('sms', new SmsChannel);
        config(['messaging.channels.sms.enabled' => true, 'services.sms.driver' => null]);
        foreach (['telegram', 'viber', 'whatsapp', 'mail'] as $key) {
            $this->fakes[$key]->available = false;
        }

        $this->assertTrue($this->deliver()->noChannel());
    }

    #[Test]
    public function allFlagsDefaultToOffAndTheDefaultOrderPutsSmsAfterTheChatChannels(): void
    {
        $this->assertFalse(config('messaging.channels.telegram.enabled'));
        $this->assertFalse(config('messaging.channels.viber.enabled'));
        $this->assertFalse(config('messaging.channels.whatsapp.enabled'));
        $this->assertFalse(config('messaging.channels.sms.enabled'));
        $this->assertFalse(config('messaging.channels.mail.enabled_otp'));

        $fresh = require base_path('config/messaging.php');
        $this->assertSame(['telegram', 'viber', 'whatsapp', 'sms', 'mail'], $fresh['order']['otp']);
        $this->assertSame(['telegram', 'viber', 'whatsapp', 'sms', 'mail', 'push'], $fresh['order']['reminder']);
    }

    #[Test]
    public function realChatChannelsAreUnavailableWithoutKeys(): void
    {
        $registry = new ChannelRegistry;
        config(['messaging.channels.telegram.enabled' => true]); // flag on, no token: still unavailable

        foreach (['telegram', 'viber', 'whatsapp', 'sms'] as $key) {
            $this->assertFalse($registry->get($key)->available(Purpose::Otp), $key);
        }
        $this->expectException(ChannelNotConfigured::class);
        $registry->get('nonsense')->send('x', new OutboundMessage(Purpose::Otp, 't', 's', 'sr'), $this->owner);
    }
}
