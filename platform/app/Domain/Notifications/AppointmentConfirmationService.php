<?php

namespace App\Domain\Notifications;

use App\Domain\Messaging\ChannelDispatcher;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Owner;
use Throwable;

/**
 * C-14 / spec 008: the owner is told that an appointment is confirmed over the same channel cascade as reminders
 * (first channel that is switched on, configured, enabled for the practice, consented and reachable; a failing
 * one falls through). Exactly one confirmation per appointment (a `sent` log row blocks a repeat); a failed
 * attempt is logged and may be retried by the next confirmation. The body names the practice, the animal and
 * the time only, never a reason or any clinical text. Never throws into the confirmation itself.
 */
class AppointmentConfirmationService
{
    public const TYPE = 'appointment_confirmation';

    public function __construct(private readonly ChannelDispatcher $dispatcher) {}

    public function send(Appointment $appointment): bool
    {
        try {
            if ($appointment->status !== 'confirmed' || $appointment->starts_at === null || $appointment->starts_at->isPast() || $this->alreadySent($appointment)) {
                return false;
            }
            $appointment->loadMissing(['owner', 'animal', 'organization']);
            $owner = $appointment->owner;
            if (! $owner instanceof Owner || ! $owner->is_active || $owner->anonymized_at !== null) {
                return false;
            }

            return $this->dispatcher->deliver(
                [$owner],
                Purpose::Confirmation,
                fn (Owner $o) => $this->message($o, $appointment),
                fn (string $channel, Owner $o, ?Throwable $e) => $this->log($appointment, $o, $channel, $e === null ? 'sent' : 'failed', $e === null ? null : $e::class),
            )->delivered();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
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
            Purpose::Confirmation,
            (string) __('reminders.confirmation_body', $params, $locale),
            (string) __('reminders.confirmation_subject', $params, $locale),
            $locale,
            [$params['animal'], $params['practice'], $params['when']],
        );
    }

    private function alreadySent(Appointment $a): bool
    {
        return Notification::query()->where('type', self::TYPE)->where('status', 'sent')
            ->where('notifiable_type', 'appointments')->where('notifiable_id', $a->id)->exists();
    }

    private function log(Appointment $a, Owner $owner, string $channel, string $status, ?string $error): void
    {
        Notification::forceCreate([
            'organization_id' => $a->organization_id,
            'type' => self::TYPE,
            'notifiable_type' => 'appointments',
            'notifiable_id' => $a->id,
            'data' => ['appointment_id' => $a->id, 'owner_id' => $owner->id],
            'channel' => $channel,
            'status' => $status,
            'sent_at' => $status === 'sent' ? now() : null,
            'error_message' => $error,
        ]);
    }
}
