<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Appointment $appointment,
        public int $hoursBefore
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->preferences['push_opt_in'] ?? true) {
            $channels[] = 'push';
        }
        if (($notifiable->preferences['email_opt_in'] ?? true) && $notifiable->email) {
            $channels[] = 'mail';
        }
        if (($notifiable->preferences['sms_opt_in'] ?? false) && $notifiable->phone) {
            $channels[] = 'sms';
        }
        if (($notifiable->preferences['whatsapp_opt_in'] ?? false) && $notifiable->phone) {
            $channels[] = 'whatsapp';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Podsjećanje na termin')
            ->greeting("Poštovani {$notifiable->getFullName()},")
            ->line("Podsjećamo Vas na zakazani termin za Vašu životinju {$this->appointment->animal->name}.")
            ->line("Usluga: {$this->appointment->service->name}")
            ->line("Vrijeme: {$this->appointment->starts_at->format('d.m.Y. u H:i')}")
            ->line('Veterinar: '.($this->appointment->practitioner?->getFullName() ?? 'Nije dodijeljen'))
            ->line('Prostorija: '.($this->appointment->room?->name ?? 'Nije dodijeljena'))
            ->action('Pogledaj termin', url("/portal/appointments/{$this->appointment->id}"))
            ->line('Hvala na povjerenju!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'appointment_reminder',
            'appointment_id' => $this->appointment->id,
            'hours_before' => $this->hoursBefore,
            'title' => 'Podsjećanje na termin',
            'body' => "Termin za {$this->appointment->animal->name} za {$this->appointment->starts_at->format('d.m.Y. u H:i')}",
            'data' => [
                'appointment_id' => $this->appointment->id,
                'animal_name' => $this->appointment->animal->name,
                'service' => $this->appointment->service->name,
                'starts_at' => $this->appointment->starts_at->toIso8601String(),
                'practitioner' => $this->appointment->practitioner?->getFullName(),
            ],
        ];
    }
}
