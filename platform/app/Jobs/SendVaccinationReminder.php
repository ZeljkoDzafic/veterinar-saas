<?php

namespace App\Jobs;

use App\Jobs\Middleware\InTenantContext;
use App\Mail\VaccinationReminderMail;
use App\Models\VaccinationReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendVaccinationReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int|string $reminderId,
        public array $channels = ['push', 'email', 'sms'],
        public int|string|null $organizationId = null
    ) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new InTenantContext($this->organizationId)];
    }

    public function handle(): void
    {
        $reminder = VaccinationReminder::with(['animal.owner', 'vaccine'])
            ->find($this->reminderId);

        if (! $reminder || $reminder->status !== 'sent') {
            return;
        }

        $owner = $reminder->animal->owner;
        if (! $owner) {
            return;
        }

        foreach ($this->channels as $channel) {
            try {
                $this->sendViaChannel($owner, $reminder, $channel);
            } catch (\Exception $e) {
                Log::error("Failed to send vaccination reminder via {$channel}", [
                    'reminder_id' => $this->reminderId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $reminder->markCompleted();
    }

    protected function sendViaChannel($owner, $reminder, string $channel): void
    {
        $message = $this->buildMessage($reminder);

        match ($channel) {
            'push' => $this->sendPush($owner, $message),
            'email' => $this->sendEmail($owner, $message),
            'sms' => $this->sendSms($owner, $message),
            'whatsapp' => $this->sendWhatsApp($owner, $message),
            default => null,
        };
    }

    protected function buildMessage($reminder): array
    {
        $vaccine = $reminder->vaccine->getLocalizedName($reminder->animal->owner->preferred_language ?? 'bs');
        $animal = $reminder->animal->name;
        $dueDate = $reminder->due_date->format('d.m.Y.');

        $lang = $reminder->animal->owner->preferred_language ?? 'bs';

        $templates = [
            'bs' => "Podsjećanje: Vakcinacija '{$vaccine}' za {$animal} je dospijela {$dueDate}. Molimo zakažite termin.",
            'sr' => "Podsjećanje: Vakcinacija '{$vaccine}' za {$animal} je dospela {$dueDate}. Molimo zakazite termin.",
            'hr' => "Podsjećanje: Cijepljenje '{$vaccine}' za {$animal} je dospjelo {$dueDate}. Molimo zakazite termin.",
            'en' => "Reminder: Vaccination '{$vaccine}' for {$animal} is due on {$dueDate}. Please schedule an appointment.",
        ];

        return [
            'title' => $lang === 'en' ? 'Vaccination Due' : 'Vakcinacija dospijela',
            'body' => $templates[$lang] ?? $templates['bs'],
            'data' => [
                'reminder_id' => $reminder->id,
                'animal_id' => $reminder->animal_id,
                'vaccine_id' => $reminder->vaccine_id,
                'due_date' => $reminder->due_date->toDateString(),
            ],
        ];
    }

    protected function sendPush($owner, array $message): void
    {
        // Send via Firebase/OneSignal
        // Implementation depends on push provider
    }

    protected function sendEmail($owner, array $message): void
    {
        if (! $owner->email) {
            return;
        }

        Mail::to($owner->email)->send(new VaccinationReminderMail($message));
    }

    protected function sendSms($owner, array $message): void
    {
        if (! $owner->phone) {
            return;
        }

        // Send via Infobip/Twilio
        // Implementation depends on SMS provider
    }

    protected function sendWhatsApp($owner, array $message): void
    {
        if (! $owner->phone) {
            return;
        }

        // Send via WhatsApp Business API
    }
}
