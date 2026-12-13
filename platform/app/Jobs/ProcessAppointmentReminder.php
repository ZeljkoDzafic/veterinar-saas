<?php

namespace App\Jobs;

use App\Jobs\Middleware\InTenantContext;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessAppointmentReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $appointmentId,
        public int $hoursBefore = 24,
        public int|string|null $organizationId = null
    ) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new InTenantContext($this->organizationId)];
    }

    public function handle(): void
    {
        $appointment = Appointment::with(['animal.owner', 'service', 'practitioner'])
            ->find($this->appointmentId);

        if (! $appointment) {
            return;
        }

        $owner = $appointment->animal->owner;
        if (! $owner) {
            return;
        }

        $hoursUntil = (int) now()->diffInHours($appointment->starts_at, false);

        // Only send if within the reminder window
        if ($hoursUntil > $this->hoursBefore || $hoursUntil < 0) {
            return;
        }

        // Check if already sent for this window
        $alreadySent = $appointment->animal->notifications()
            ->where('type', AppointmentReminder::class)
            ->where('data->appointment_id', $appointment->id)
            ->where('data->hours_before', $this->hoursBefore)
            ->where('status', 'sent')
            ->exists();

        if ($alreadySent) {
            return;
        }

        $owner->notify(new AppointmentReminder($appointment, $this->hoursBefore));
    }
}
