<?php

namespace App\Domain\Notifications;

use App\Domain\Messaging\ChannelDispatcher;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Owner;
use Illuminate\Support\Collection;
use Throwable;

/**
 * D-02 / spec 008: appointment reminder cascade. Per window (e.g. 24 h and 2 h before) every confirmed
 * appointment gets ONE reminder, delivered over the first channel of the shared channel cascade
 * (config/messaging.php `order.reminder`: Telegram, Viber, WhatsApp, SMS, e-mail, push) that is switched on,
 * configured, enabled for the practice, consented by the owner (`owners.preferences.consent_channels`) and
 * reachable; a failing channel falls through to the next. Chat channels, SMS and push need an explicit
 * opt-in; e-mail is a service message (allowed unless refused). SMS is optional and off by default.
 * Idempotent: a window already `sent` is never repeated. The body carries no clinical content. Runs inside
 * one organization's RLS context (OrganizationRunner).
 */
class AppointmentReminderService
{
    public function __construct(private readonly ChannelDispatcher $dispatcher) {}

    /** @return int number of reminders sent */
    public function sendDue(): int
    {
        $sent = 0;
        foreach ((array) config('notifications.reminders.windows_hours', [24, 2]) as $hours) {
            $hours = (int) $hours;
            /** @var Collection<int, Appointment> $due */
            $due = Appointment::query()->with(['animal', 'owner', 'service', 'organization'])
                ->where('status', 'confirmed')
                ->where('starts_at', '>', now())
                ->where('starts_at', '<=', now()->addHours($hours))
                ->whereRaw("created_at <= starts_at - (? * interval '1 hour')", [$hours])
                ->orderBy('starts_at')->limit(500)->get();

            foreach ($due as $appointment) {
                if ($this->alreadySent($appointment, $hours)) {
                    continue;
                }
                if ($this->remind($appointment, $hours)) {
                    $sent++;
                }
            }
        }

        return $sent;
    }

    public function remind(Appointment $appointment, int $hours): bool
    {
        $owner = $appointment->owner;
        if (! $owner instanceof Owner || ! $owner->is_active || $owner->anonymized_at !== null) {
            return false;
        }

        $result = $this->dispatcher->deliver(
            [$owner],
            Purpose::Reminder,
            fn (Owner $o) => $this->message($o, $appointment),
            fn (string $channel, Owner $o, ?Throwable $e) => $e === null
                ? $this->log($appointment, $o, $channel, $hours, 'sent')
                : $this->log($appointment, $o, $channel, $hours, 'failed', $e::class),
        );

        return $result->delivered();
    }

    /** @return list<string> the channel keys that would carry a reminder for this owner now, in cascade order */
    public function channelsFor(Owner $owner): array
    {
        return array_map(fn (array $c) => $c['channel']->key(), $this->dispatcher->candidates([$owner], Purpose::Reminder));
    }

    private function message(Owner $owner, Appointment $a): OutboundMessage
    {
        $params = [
            'animal' => (string) $a->animal?->name,
            'practice' => (string) $a->organization?->name,
            'when' => $a->starts_at->copy()->setTimezone((string) config('app.display_timezone'))->format('d.m.Y. H:i'),
        ];
        $locale = $owner->preferred_language ?: (string) config('app.locale');

        return new OutboundMessage(
            Purpose::Reminder,
            (string) __('reminders.sms', $params, $locale),
            (string) __('reminders.subject', $params, $locale),
            $locale,
            [$params['animal'], $params['practice'], $params['when']],
        );
    }

    private function alreadySent(Appointment $a, int $hours): bool
    {
        return Notification::query()->where('type', 'appointment_reminder')->where('status', 'sent')
            ->where('notifiable_type', 'appointments')->where('notifiable_id', $a->id)
            ->where('metadata->hours_before', $hours)->exists();
    }

    private function log(Appointment $a, Owner $owner, string $channel, int $hours, string $status, ?string $error = null): void
    {
        Notification::forceCreate([
            'organization_id' => $a->organization_id,
            'type' => 'appointment_reminder',
            'notifiable_type' => 'appointments',
            'notifiable_id' => $a->id,
            'data' => ['appointment_id' => $a->id, 'owner_id' => $owner->id],
            'channel' => $channel,
            'status' => $status,
            'sent_at' => $status === 'sent' ? now() : null,
            'error_message' => $error,
            'metadata' => ['hours_before' => $hours],
        ]);
    }
}
