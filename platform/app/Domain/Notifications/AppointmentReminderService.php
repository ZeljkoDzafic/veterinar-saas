<?php

namespace App\Domain\Notifications;

use App\Domain\Push\PushNotifier;
use App\Mail\VaccinationReminderMail;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Owner;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * D-02: appointment reminder cascade. Per window (e.g. 24 h and 2 h before) every confirmed
 * appointment gets ONE reminder, delivered over the first channel of the cascade that the owner
 * allows (`owners.preferences.consent_channels`) and that works; a failing channel falls through
 * to the next. E-mail is a service message (allowed unless explicitly refused); SMS, WhatsApp and
 * push need an explicit opt-in. Idempotent: a window already `sent` is never repeated. The body
 * carries no clinical content. Runs inside one organization's RLS context (OrganizationRunner).
 */
class AppointmentReminderService
{
    public function __construct(private readonly SmsGateway $sms, private readonly PushNotifier $push) {}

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

        foreach ($this->channelsFor($owner) as $channel) {
            try {
                $this->deliver($channel, $owner, $appointment);
            } catch (Throwable $e) {
                $this->log($appointment, $owner, $channel, $hours, 'failed', $e::class);

                continue; // cascade: next channel
            }
            $this->log($appointment, $owner, $channel, $hours, 'sent');

            return true;
        }

        return false;
    }

    /** @return list<string> the cascade for appointments, filtered by consent and available contact data */
    public function channelsFor(Owner $owner): array
    {
        $consent = (array) (($owner->preferences ?? [])['consent_channels'] ?? []);
        $out = [];
        foreach ((array) config('notifications.cascade.appointment', ['mail', 'sms']) as $channel) {
            $allowed = match ($channel) {
                'mail' => ($consent['mail'] ?? true) !== false && filled($owner->email),
                'sms' => ($consent['sms'] ?? false) === true && filled($owner->phone),
                'push' => ($consent['push'] ?? false) === true && $this->push->canReach($owner),
                default => false, // whatsapp: no sender wired here
            };
            if ($allowed) {
                $out[] = $channel;
            }
        }

        return $out;
    }

    private function deliver(string $channel, Owner $owner, Appointment $a): void
    {
        $params = [
            'animal' => (string) $a->animal?->name,
            'practice' => (string) $a->organization?->name,
            'when' => $a->starts_at->copy()->setTimezone((string) config('app.display_timezone'))->format('d.m.Y. H:i'),
        ];
        $locale = $owner->preferred_language ?: config('app.locale');

        if ($channel === 'mail') {
            Mail::to($owner->email)->send(new VaccinationReminderMail([
                'title' => __('reminders.subject', $params, $locale),
                'body' => __('reminders.body', $params, $locale),
            ]));

            return;
        }
        if ($channel === 'push') {
            if ($this->push->notifyOwner($owner) < 1) {
                throw new \RuntimeException('push_not_delivered');
            }

            return;
        }
        $this->sms->send((string) $owner->phone, __('reminders.sms', $params, $locale));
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
