<?php

namespace Tests\Feature\Notifications;

use App\Domain\Notifications\AppointmentReminderService;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\Owner;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class AppointmentReminderTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->org = $this->makeOrg('Ambulanta R');
        $this->owner = $this->makeOwner($this->org, 'r@example.test', 'Rea');
        $this->owner->forceFill(['phone' => '+38761000111'])->save();
    }

    private function appointment(int $hoursAhead, string $status = 'confirmed', ?int $bookedHoursAgo = 100): Appointment
    {
        $animal = $this->makeAnimal($this->org, $this->owner, 'Reks');
        $a = $this->makeAppointment($this->org, $this->owner, $animal, $status, now()->addHours($hoursAhead));
        DB::table('appointments')->where('id', $a->id)->update(['created_at' => now()->subHours((int) $bookedHoursAgo)]);

        return $a->refresh();
    }

    #[Test]
    public function aConfirmedAppointmentGetsOneReminderPerWindowAndNeverTwice(): void
    {
        $this->appointment(20);
        $service = app(AppointmentReminderService::class);

        $this->assertSame(1, $service->sendDue());
        $this->assertSame(0, $service->sendDue());
        $this->assertSame(1, Notification::query()->where('type', 'appointment_reminder')->where('status', 'sent')->count());
    }

    #[Test]
    public function requestedCancelledAndTooLateBookedAppointmentsGetNothing(): void
    {
        $this->appointment(20, 'requested');
        $this->appointment(20, 'cancelled');
        $this->appointment(20, 'confirmed', 1); // booked 1 h ago: the 24 h window never applied
        $this->appointment(30); // outside every window

        $this->assertSame(0, app(AppointmentReminderService::class)->sendDue());
    }

    #[Test]
    public function smsNeedsExplicitConsentAndMailRefusalFallsThrough(): void
    {
        config(['messaging.channels.sms.enabled' => true, 'services.sms.driver' => 'infobip', 'messaging.order.reminder' => ['sms', 'mail']]);
        $service = app(AppointmentReminderService::class);
        $this->assertSame(['mail'], $service->channelsFor($this->owner));

        $this->owner->forceFill(['preferences' => ['consent_channels' => ['mail' => false, 'sms' => true]]]);
        $this->assertSame(['sms'], $service->channelsFor($this->owner));

        $this->owner->forceFill(['preferences' => ['consent_channels' => ['mail' => false]]]);
        $this->assertSame([], $service->channelsFor($this->owner));
    }

    #[Test]
    public function aFailingChannelCascadesToTheNextOne(): void
    {
        config(['messaging.channels.sms.enabled' => true, 'services.sms.driver' => 'infobip', 'messaging.order.reminder' => ['mail', 'sms']]);
        $this->owner->forceFill(['preferences' => ['consent_channels' => ['sms' => true]]])->save();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $sms = new class implements SmsGateway
        {
            public array $sent = [];

            public function send(string $to, string $text): void
            {
                $this->sent[] = $to;
            }
        };
        $this->app->instance(SmsGateway::class, $sms);
        $this->appointment(20);

        $this->assertSame(1, app(AppointmentReminderService::class)->sendDue());
        $this->assertSame(['+38761000111'], $sms->sent);
        $channels = Notification::query()->orderBy('id')->get(['channel', 'status'])->map(fn ($n) => $n->channel.':'.$n->status)->all();
        $this->assertSame(['mail:failed', 'sms:sent'], $channels);
    }
}
