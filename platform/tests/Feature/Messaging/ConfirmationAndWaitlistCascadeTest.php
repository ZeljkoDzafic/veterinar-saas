<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ChannelConsent;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Purpose;
use App\Domain\Notifications\AppointmentConfirmationService;
use App\Domain\Scheduling\WaitlistService;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Models\Waitlist;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeChannel;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** C-14: appointment confirmation and the waiting-list offer use the shared channel cascade (consent, fall-through, log). */
class ConfirmationAndWaitlistCascadeTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private Owner $owner;

    private FakeChannel $telegram;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->org = $this->makeOrg('Potvrde');
        $this->owner = $this->makeOwner($this->org, 'potvrda@example.test', 'Tea');
        $this->telegram = new FakeChannel('telegram');
        app(ChannelRegistry::class)->use('telegram', $this->telegram);
    }

    private function appointment(string $status = 'requested', string $when = '+3 days 10:00'): Appointment
    {
        $animal = $this->makeAnimal($this->org, $this->owner, 'Reks');

        return $this->makeAppointment($this->org, $this->owner, $animal, $status, new \DateTimeImmutable($when));
    }

    #[Test]
    public function confirmingAnAppointmentTellsTheOwnerOverTheFirstConsentedChannelExactlyOnce(): void
    {
        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        $appointment = $this->appointment();

        $appointment->confirm($this->memberOf($this->org, 'reception'));

        $this->assertCount(1, $this->telegram->sent);
        $message = $this->telegram->sent[0]['message'];
        $this->assertSame(Purpose::Confirmation, $message->purpose);
        $this->assertStringContainsString('Reks', $message->text);
        $this->assertSame('Reks', $message->variables[0]);
        Mail::assertNothingSent();

        // a second confirmation attempt for the same appointment is not repeated
        $this->assertFalse(app(AppointmentConfirmationService::class)->send($appointment->refresh()));
        $this->assertCount(1, $this->telegram->sent);
        $this->assertSame(['telegram:sent'], Notification::query()->where('type', 'appointment_confirmation')->get()->map(fn ($n) => "{$n->channel}:{$n->status}")->all());
    }

    #[Test]
    public function withoutConsentOrWithAFailingChannelEmailCarriesItAndTheFailureIsLogged(): void
    {
        // chat channel reachable but never consented -> mail
        $this->appointment()->confirm($this->memberOf($this->org, 'reception'));
        $this->assertCount(0, $this->telegram->sent);
        Mail::assertSentCount(1);

        // consented but failing -> falls through to mail, both attempts logged
        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        $this->telegram->fails = true;
        $this->appointment('requested', '+4 days 10:00')->confirm($this->memberOf($this->org, 'reception'));
        Mail::assertSentCount(2);
        $log = Notification::query()->where('type', 'appointment_confirmation')->orderBy('id')->get()->map(fn ($n) => "{$n->channel}:{$n->status}")->all();
        $this->assertSame(['mail:sent', 'telegram:failed', 'mail:sent'], $log);
    }

    #[Test]
    public function aPastOrNotConfirmedAppointmentSendsNothingAndAConfirmationCanNeverBreakTheConfirm(): void
    {
        $service = app(AppointmentConfirmationService::class);
        $this->assertFalse($service->send($this->appointment('requested')));
        $this->assertFalse($service->send($this->appointment('confirmed', '-2 days')));

        $owner = $this->owner;
        $owner->forceFill(['is_active' => false])->save();
        $appointment = $this->appointment();
        $appointment->confirm($this->memberOf($this->org, 'reception'));
        $this->assertSame('confirmed', $appointment->refresh()->status);
        $this->assertSame(0, Notification::query()->where('type', 'appointment_confirmation')->count());
    }

    #[Test]
    public function theWaitlistOfferFollowsTheSameCascadeAndNeverUsesPush(): void
    {
        ChannelConsent::set($this->owner, 'telegram', true, 'test');
        $service = Service::query()->withoutGlobalScopes()->firstOrCreate(
            ['organization_id' => $this->org->id, 'name' => 'Pregled'],
            ['type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 30],
        );
        $animal = $this->makeAnimal($this->org, $this->owner, 'Reks');
        $day = now()->addDays(2);
        Waitlist::forceCreate([
            'organization_id' => $this->org->id, 'animal_id' => $animal->id, 'owner_id' => $this->owner->id, 'service_id' => $service->id,
            'preferred_date_from' => $day->toDateString(), 'preferred_date_to' => $day->toDateString(), 'urgency' => 'routine', 'status' => 'waiting',
        ]);

        $entry = app(WaitlistService::class)->offerSlot($service->id, $day->copy()->setTime(10, 0), null);

        $this->assertNotNull($entry);
        $this->assertSame('notified', $entry->status);
        $this->assertCount(1, $this->telegram->sent);
        $this->assertSame(Purpose::Waitlist, $this->telegram->sent[0]['message']->purpose);
        $this->assertSame(['telegram', 'viber', 'whatsapp', 'sms', 'mail'], app(ChannelRegistry::class)->order(Purpose::Waitlist));
    }

    #[Test]
    public function anOfferNobodyCanReceiveLeavesTheEntryWaiting(): void
    {
        $this->owner->forceFill(['email' => null])->save();
        $service = Service::query()->withoutGlobalScopes()->firstOrCreate(
            ['organization_id' => $this->org->id, 'name' => 'Pregled'],
            ['type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 30],
        );
        $animal = $this->makeAnimal($this->org, $this->owner, 'Reks');
        $day = now()->addDays(2);
        $entry = Waitlist::forceCreate([
            'organization_id' => $this->org->id, 'animal_id' => $animal->id, 'owner_id' => $this->owner->id, 'service_id' => $service->id,
            'preferred_date_from' => $day->toDateString(), 'status' => 'waiting', 'urgency' => 'routine',
        ]);

        $this->assertNull(app(WaitlistService::class)->offerSlot($service->id, $day->copy()->setTime(10, 0), null));
        $this->assertSame('waiting', $entry->refresh()->status);
    }
}
