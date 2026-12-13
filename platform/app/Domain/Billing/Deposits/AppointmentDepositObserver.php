<?php

declare(strict_types=1);

namespace App\Domain\Billing\Deposits;

use App\Domain\Billing\Packages\PackageException;
use App\Domain\Billing\Packages\PackageService;
use App\Models\Appointment;

/**
 * E-02: jedno mjesto koje veže termin sa depozitom i paketom, pa važi za SVE puteve kreiranja i promjene termina (panel,
 * portal, javno zakazivanje, servisi). Sve metode su no-op dok funkcija nije uključena za ambulantu. Promjene termina mimo
 * Eloquent-a (npr. samootkazivanje iz portala je direktan upis) hvata `deposits:reconcile`.
 */
final class AppointmentDepositObserver
{
    public function __construct(private readonly DepositService $deposits, private readonly PackageService $packages) {}

    public function created(Appointment $appointment): void
    {
        // A session of an active package that covers the service is prepaid: it is used and no deposit is asked for.
        try {
            if ($this->packages->autoRedeem($appointment) !== null) {
                return;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $this->deposits->requireForAppointment($appointment);
    }

    public function updated(Appointment $appointment): void
    {
        if (! $appointment->wasChanged('status')) {
            return;
        }

        try {
            $this->deposits->reconcileAppointment($appointment);
            $this->packages->reconcileAppointment($appointment);
        } catch (DepositException|PackageException $e) {
            report($e); // nedozvoljen prelaz ne smije srušiti promjenu termina; sweep to ponovo pokušava
        }
    }
}
