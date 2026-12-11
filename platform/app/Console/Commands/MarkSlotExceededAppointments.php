<?php

namespace App\Console\Commands;

use App\Domain\Scheduling\AppointmentStatuses;
use App\Models\Appointment;
use App\Support\Tenancy\TenantRunner;
use Illuminate\Console\Command;

/**
 * Automatski prelaz u "probijen termin" (TD Aneks 3, 2.5): termin koji je prijavljen ili u toku, a
 * ciji je kraj (uvecan za toleranciju) prosao. Radi po organizaciji pod njenim RLS kontekstom.
 * Svaki termin se mijenja kroz model (audit + outbox), ne masovnim UPDATE-om.
 */
class MarkSlotExceededAppointments extends Command
{
    protected $signature = 'appointments:mark-slot-exceeded {--grace=0 : Tolerancija u minutama nakon kraja termina}';

    protected $description = 'Prebacuje prijavljene i termine u toku kojima je isteklo vrijeme u status "probijen termin".';

    public function handle(TenantRunner $runner): int
    {
        $grace = max(0, (int) $this->option('grace'));
        $marked = 0;

        $runner->eachOrganization(function () use ($grace, &$marked): void {
            Appointment::query()
                ->whereIn('status', [AppointmentStatuses::CHECKED_IN, AppointmentStatuses::IN_PROGRESS])
                ->where('ends_at', '<', now()->subMinutes($grace))
                ->orderBy('id')
                ->each(function (Appointment $appointment) use (&$marked): void {
                    $appointment->markSlotExceeded();
                    $marked++;
                });
        });

        $this->info(sprintf('Probijenih termina: %d.', $marked));

        return self::SUCCESS;
    }
}
