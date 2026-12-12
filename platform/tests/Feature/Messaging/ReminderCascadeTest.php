<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ChannelConsent;
use App\Domain\Notifications\AppointmentReminderService;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 008: the appointment reminder uses the same cascade (+ push), only with consent. */
class ReminderCascadeTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'tg-token', 'bot_username' => 'moj_bot', 'webhook_secret' => 'whsec', 'api_base' => 'https://tg.example.test', 'timeout' => 5]]);
        $this->org = $this->makeOrg('Ambulanta T');
        $this->owner = $this->makeOwner($this->org, 't@example.test', 'Tea');
    }

    private function appointment(): void
    {
        $animal = $this->makeAnimal($this->org, $this->owner, 'Reks');
        $a = $this->makeAppointment($this->org, $this->owner, $animal, 'confirmed', now()->addHours(20));
        DB::table('appointments')->where('id', $a->id)->update(['created_at' => now()->subHours(100)]);
    }

    private function linkTelegram(): void
    {
        OwnerChannelLink::query()->withoutGlobalScopes()->create([
            'organization_id' => $this->org->id, 'owner_id' => $this->owner->id, 'channel' => 'telegram',
            'external_id' => '4711', 'external_hash' => OwnerChannelLink::hashExternal('telegram', '4711'), 'status' => 'active', 'linked_at' => now(),
        ]);
    }

    #[Test]
    public function aLinkedAndConsentedTelegramChatGetsTheReminderBeforeEmailAndIsLogged(): void
    {
        $this->linkTelegram();
        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        Http::fake(['tg.example.test/*' => Http::response(['ok' => true], 200)]);
        $this->appointment();

        $this->assertSame(1, app(AppointmentReminderService::class)->sendDue());

        Http::assertSent(fn ($r) => $r['chat_id'] === '4711' && str_contains($r['text'], 'Reks'));
        Mail::assertNothingSent();
        $this->assertSame(['telegram:sent'], Notification::query()->get(['channel', 'status'])->map(fn ($n) => "{$n->channel}:{$n->status}")->all());
    }

    #[Test]
    public function aLinkWithoutConsentIsNotUsedForRemindersAndEmailCarriesThem(): void
    {
        $this->linkTelegram(); // linked, but consent never recorded
        Http::fake();
        $this->appointment();

        $this->assertSame(1, app(AppointmentReminderService::class)->sendDue());

        Http::assertNothingSent();
        $this->assertSame(['mail:sent'], Notification::query()->get(['channel', 'status'])->map(fn ($n) => "{$n->channel}:{$n->status}")->all());
    }

    #[Test]
    public function aFailingTelegramFallsBackToEmailAndBothAttemptsAreLogged(): void
    {
        $this->linkTelegram();
        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        Http::fake(['tg.example.test/*' => Http::response([], 500)]);
        $this->appointment();

        $this->assertSame(1, app(AppointmentReminderService::class)->sendDue());

        $this->assertSame(['telegram:failed', 'mail:sent'], Notification::query()->orderBy('id')->get(['channel', 'status'])->map(fn ($n) => "{$n->channel}:{$n->status}")->all());
    }

    #[Test]
    public function aBlockedBotStopsTheLinkAndWithdrawsConsent(): void
    {
        $this->linkTelegram();
        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        Http::fake(['tg.example.test/*' => Http::response([], 403)]);
        $this->appointment();

        app(AppointmentReminderService::class)->sendDue();

        $this->assertFalse(ChannelConsent::get($this->owner->refresh(), 'telegram'));
        $this->assertSame('stopped', OwnerChannelLink::query()->withoutGlobalScopes()->where('owner_id', $this->owner->id)->value('status'));
    }
}
