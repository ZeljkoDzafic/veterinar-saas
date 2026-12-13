<?php

declare(strict_types=1);

namespace App\Domain\Billing\Deposits;

use App\Domain\Billing\CreditNoteRecorder;
use App\Domain\Billing\DepositsPackagesFeature;
use App\Domain\Billing\Payments\GatewayCheckout;
use App\Domain\Billing\Payments\PaymentGateway;
use App\Domain\Billing\Payments\PaymentGatewayUnavailableException;
use App\Domain\Scheduling\AppointmentStatuses;
use App\Models\Appointment;
use App\Models\AppointmentDeposit;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServicePricing;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * E-02 / ADR-0021: depoziti za termine. JEDINO mjesto koje mijenja `appointment_deposits.status`.
 *
 * Životni ciklus: pending -> paid -> applied | refund_pending -> refunded | forfeited; pending -> expired | cancelled.
 *  - Pravilo po usluzi (`services.deposit_*`): iznos ili procenat trenutne cijene, rok uplate, puni povrat ako je otkazano
 *    najmanje N sati prije termina, no-show zadržava (ili vraća, po usluzi). Nema cijena u kodu: usluga bez podešenog
 *    depozita (ili procenat bez cijene usluge) ne traži depozit.
 *  - Uplata: online samo kroz `PaymentGateway` (Null zadano, FAIL-CLOSED), inače ručno na recepciji (`markPaid`).
 *  - Povrat: kroz provajdera samo ako ga integracija podržava; inače `refund_pending` pa ga osoblje potvrdi nakon ručnog povrata.
 *  - Veza na račun: `applyToInvoice` prebacuje uplatu na račun (Payment + paid_amount), nikad ne fiskalizuje ništa samo.
 * Sve iza zastavice `deposits_packages` (`DepositsPackagesFeature`); isključeno = nijedna metoda ne mijenja ništa.
 */
final class DepositService
{
    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        AppointmentDeposit::PENDING => [AppointmentDeposit::PAID, AppointmentDeposit::EXPIRED, AppointmentDeposit::CANCELLED],
        AppointmentDeposit::PAID => [AppointmentDeposit::APPLIED, AppointmentDeposit::REFUND_PENDING, AppointmentDeposit::REFUNDED, AppointmentDeposit::FORFEITED],
        AppointmentDeposit::REFUND_PENDING => [AppointmentDeposit::REFUNDED],
    ];

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly AuditLogger $audit,
        private readonly DepositsPackagesFeature $feature,
        private readonly CreditNoteRecorder $creditNotes,
    ) {}

    public function gatewayAvailable(): bool
    {
        return $this->gateway->available();
    }

    /** Šta usluga traži (null = bez depozita ili nedovoljno podataka: fail-closed, nikad izmišljen iznos). */
    public function requirementFor(Service $service): ?DepositRequirement
    {
        if ($service->deposit_mode === 'none' || $service->deposit_value === null || (float) $service->deposit_value <= 0) {
            return null;
        }

        $pricing = ServicePricing::query()->where('service_id', $service->id)
            ->whereDate('effective_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', now()))
            ->orderByDesc('is_default')->orderByDesc('effective_from')->first();
        $currency = $pricing instanceof ServicePricing ? $pricing->currency : 'BAM';

        if ($service->deposit_mode === 'fixed') {
            $amount = (float) $service->deposit_value;
        } else {
            if ($pricing === null || (float) $pricing->base_price <= 0 || (float) $service->deposit_value > 100) {
                return null;
            }
            $amount = round((float) $pricing->base_price * (float) $service->deposit_value / 100, 2);
        }
        if ($amount <= 0) {
            return null;
        }

        return new DepositRequirement(
            number_format($amount, 2, '.', ''),
            $currency,
            (int) ($service->deposit_due_hours ?? config('deposits.deposit.due_hours', 24)),
            (int) ($service->deposit_refund_hours ?? config('deposits.deposit.refund_hours', 24)),
            $service->deposit_forfeit_on_no_show,
        );
    }

    /** Poziva se pri kreiranju termina (observer). Idempotentno: jedan depozit po terminu. */
    public function requireForAppointment(Appointment $appointment): ?AppointmentDeposit
    {
        if (! $this->feature->enabledFor($appointment->organization_id)
            || ! in_array($appointment->status, [AppointmentStatuses::REQUESTED, AppointmentStatuses::HELD, AppointmentStatuses::CONFIRMED], true)) {
            return null;
        }
        $existing = AppointmentDeposit::query()->where('appointment_id', $appointment->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $service = Service::query()->find($appointment->service_id);
        $requirement = $service instanceof Service ? $this->requirementFor($service) : null;
        if ($requirement === null) {
            return null;
        }

        $start = CarbonImmutable::instance($appointment->starts_at);
        $due = CarbonImmutable::now()->addHours($requirement->dueHours);

        return DB::transaction(function () use ($appointment, $service, $requirement, $start, $due): AppointmentDeposit {
            $deposit = AppointmentDeposit::create([
                'organization_id' => $appointment->organization_id,
                'appointment_id' => $appointment->id,
                'owner_id' => $appointment->owner_id,
                'service_id' => $service?->id,
                'amount' => $requirement->amount,
                'currency' => $requirement->currency,
                'status' => AppointmentDeposit::PENDING,
                'due_at' => $due->greaterThan($start) ? $start : $due,
                'refund_deadline_at' => $start->subHours($requirement->refundHours),
                'forfeit_on_no_show' => $requirement->forfeitOnNoShow,
            ]);
            $this->record('deposit.required', $deposit);

            return $deposit;
        });
    }

    /** Uplata evidentirana na recepciji (ili potvrđena od provajdera kroz `completeOnline`). */
    public function markPaid(AppointmentDeposit $deposit, string $method, ?string $reference = null, int|string|null $userId = null, ?string $provider = null): AppointmentDeposit
    {
        $this->assertEnabled($deposit);
        if (! in_array($method, ['cash', 'card', 'bank_transfer', 'online', 'other'], true)) {
            throw new DepositException('invalid_method');
        }

        return $this->transition($deposit, AppointmentDeposit::PAID, [
            'paid_at' => now(), 'payment_method' => $method, 'provider' => $provider, 'provider_reference' => $reference !== null ? Str::limit($reference, 120, '') : null,
            'recorded_by_user_id' => $userId,
        ], $userId, ['method' => $method]);
    }

    /** Za adapter provajdera nakon provjere potpisa callbacka (adapter ne postoji dok se provajder ne odabere). */
    public function completeOnline(AppointmentDeposit $deposit, string $provider, string $reference): AppointmentDeposit
    {
        return $this->markPaid($deposit, 'online', $reference, null, $provider);
    }

    /**
     * Hostovana uplata kroz provajdera.
     *
     * @throws PaymentGatewayUnavailableException kad provajder nije podešen (uplata na recepciji)
     */
    public function checkout(AppointmentDeposit $deposit): GatewayCheckout
    {
        $this->assertEnabled($deposit);
        if ($deposit->status !== AppointmentDeposit::PENDING) {
            throw new DepositException('not_payable');
        }

        return $this->gateway->checkout($deposit, 'dep-'.$deposit->id.'-'.Str::lower(Str::random(10)));
    }

    /**
     * Obrada jednog termina: otkazan/no-show/istek depozita. Idempotentno; zove se iz observera i iz sweep-a.
     */
    public function reconcileAppointment(Appointment $appointment): ?AppointmentDeposit
    {
        if (! $this->feature->enabledFor($appointment->organization_id)) {
            return null;
        }
        $deposit = AppointmentDeposit::query()->where('appointment_id', $appointment->id)->first();

        return $deposit === null ? null : $this->resolve($deposit, $appointment);
    }

    /**
     * Sweep za tekuću ambulantu (RLS kontekst postavlja pozivalac): istekli depoziti i depoziti terminâ koji su otkazani ili
     * propušteni mimo observera (npr. samootkazivanje iz portala je direktan upis).
     *
     * @return array{expired: int, resolved: int}
     */
    public function reconcile(): array
    {
        $expired = 0;
        $resolved = 0;

        AppointmentDeposit::query()->whereIn('status', [AppointmentDeposit::PENDING, AppointmentDeposit::PAID])
            ->with('appointment')->orderBy('id')->each(function (AppointmentDeposit $deposit) use (&$expired, &$resolved): void {
                if (! $this->feature->enabledFor($deposit->organization_id)) {
                    return;
                }
                $before = $deposit->status;
                $after = $this->resolve($deposit, $deposit->appointment);
                if ($after->status !== $before) {
                    $after->status === AppointmentDeposit::EXPIRED ? $expired++ : $resolved++;
                }
            });

        return ['expired' => $expired, 'resolved' => $resolved];
    }

    private function resolve(AppointmentDeposit $deposit, ?Appointment $appointment): AppointmentDeposit
    {
        /** @var string|null $status */
        $status = $appointment?->status;
        $cancelledKinds = AppointmentStatuses::CANCELLED_KINDS;

        if ($deposit->status === AppointmentDeposit::PENDING) {
            if (in_array($status, [...$cancelledKinds, AppointmentStatuses::NO_SHOW], true)) {
                return $this->transition($deposit, AppointmentDeposit::CANCELLED, ['resolution' => 'appointment_'.$status], null, []);
            }
            if ($deposit->due_at->lessThan(now())) {
                $expired = $this->transition($deposit, AppointmentDeposit::EXPIRED, ['resolution' => 'not_paid_in_time'], null, []);
                $this->cancelUnconfirmedAppointment($appointment);

                return $expired;
            }

            return $deposit;
        }

        if ($deposit->status !== AppointmentDeposit::PAID) {
            return $deposit;
        }

        return match (true) {
            in_array($status, [AppointmentStatuses::CANCELLED_BY_VET, AppointmentStatuses::CANCELLED_JUSTIFIED], true) => $this->refund($deposit, $status === AppointmentStatuses::CANCELLED_BY_VET ? 'vet_cancelled' : 'cancelled_justified'),
            $status === AppointmentStatuses::CANCELLED => $this->cancelledInTime($deposit, $appointment) ? $this->refund($deposit, 'cancelled_in_time') : $this->forfeit($deposit, 'cancelled_late'),
            $status === AppointmentStatuses::NO_SHOW => $deposit->forfeit_on_no_show ? $this->forfeit($deposit, 'no_show') : $this->refund($deposit, 'no_show_refund'),
            default => $deposit,
        };
    }

    private function cancelledInTime(AppointmentDeposit $deposit, ?Appointment $appointment): bool
    {
        $at = $appointment !== null && $appointment->cancelled_at !== null ? $appointment->cancelled_at : now();

        return $deposit->refund_deadline_at === null || $at->lessThanOrEqualTo($deposit->refund_deadline_at);
    }

    private function cancelUnconfirmedAppointment(?Appointment $appointment): void
    {
        if ($appointment === null || ! config('deposits.deposit.expire_cancels_appointment', true)
            || ! in_array($appointment->status, [AppointmentStatuses::REQUESTED, AppointmentStatuses::HELD], true)) {
            return;
        }
        $appointment->forceFill(['status' => AppointmentStatuses::CANCELLED, 'cancelled_at' => now(), 'cancellation_reason' => 'deposit_not_paid'])->save();
    }

    /** Povrat: provajdera (ako može) ili ručno (`refund_pending` dok osoblje ne potvrdi). */
    public function refund(AppointmentDeposit $deposit, string $resolution = 'refund', int|string|null $userId = null): AppointmentDeposit
    {
        $this->assertEnabled($deposit);
        $viaGateway = $deposit->provider !== null && $deposit->provider === $this->gateway->identifier() && $this->gateway->available() && $this->gateway->supportsRefund();

        if ($viaGateway) {
            try {
                if ($this->gateway->refund($deposit)) {
                    return $this->transition($deposit, AppointmentDeposit::REFUNDED, ['resolution' => $resolution, 'refund_amount' => $deposit->amount, 'refunded_at' => now()], $userId, ['via' => 'gateway']);
                }
            } catch (PaymentGatewayUnavailableException) {
                // padamo na ručni povrat
            }
        }

        return $this->transition($deposit, AppointmentDeposit::REFUND_PENDING, ['resolution' => $resolution], $userId, ['via' => 'manual']);
    }

    /** Osoblje potvrđuje da je novac ručno vraćen vlasniku. */
    public function confirmManualRefund(AppointmentDeposit $deposit, int|string|null $userId = null): AppointmentDeposit
    {
        $this->assertEnabled($deposit);

        return $this->transition($deposit, AppointmentDeposit::REFUNDED, ['refund_amount' => $deposit->amount, 'refunded_at' => now()], $userId, ['via' => 'manual']);
    }

    /** Depozit se zadržava (no-show / kasno otkazivanje). Računovodstveni/fiskalni tretman zadržanog iznosa je odluka ambulante. */
    public function forfeit(AppointmentDeposit $deposit, string $resolution = 'forfeited', int|string|null $userId = null): AppointmentDeposit
    {
        $this->assertEnabled($deposit);

        return $this->transition($deposit, AppointmentDeposit::FORFEITED, ['resolution' => $resolution, 'forfeited_at' => now()], $userId, []);
    }

    /**
     * Uplata depozita se prebacuje na račun istog vlasnika (jedna uplata, `payments` red + `paid_amount`). Depozit veći od
     * preostalog iznosa računa se odbija (osoblje prvo prilagodi račun ili vrati razliku): bez tihog zaokruživanja.
     *
     * @throws DepositException
     */
    public function applyToInvoice(AppointmentDeposit $deposit, Invoice $invoice, int|string|null $userId = null): AppointmentDeposit
    {
        $this->assertEnabled($deposit);

        return DB::transaction(function () use ($deposit, $invoice, $userId): AppointmentDeposit {
            $locked = $this->locked($deposit);
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status !== AppointmentDeposit::PAID) {
                throw new DepositException('invalid_transition');
            }
            if ($invoice->owner_id !== $locked->owner_id || $invoice->currency !== $locked->currency || in_array($invoice->status, ['cancelled', 'refunded'], true)) {
                throw new DepositException('invoice_mismatch');
            }
            $amount = (float) $locked->amount;
            if ($invoice->getBalance() + 0.00001 < $amount) {
                throw new DepositException('deposit_exceeds_balance');
            }

            Payment::create([
                'organization_id' => $locked->organization_id,
                'invoice_id' => $invoice->id,
                'owner_id' => $locked->owner_id,
                'payment_number' => 'DEP-'.$locked->id,
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'method' => in_array($locked->payment_method, ['cash', 'card', 'bank_transfer'], true) ? $locked->payment_method : 'other',
                'status' => 'completed',
                'provider' => $locked->provider,
                'paid_at' => now(),
                'metadata' => ['deposit_id' => $locked->id],
            ]);
            $paid = round($invoice->paid_amount + $amount, 2);
            $full = $paid >= $invoice->total;
            $invoice->forceFill([
                'paid_amount' => $paid,
                'status' => $full ? 'paid' : 'partially_paid',
                'paid_at' => $full ? now() : $invoice->paid_at,
            ])->save();

            return $this->transition($locked, AppointmentDeposit::APPLIED, ['applied_invoice_id' => $invoice->id, 'resolution' => 'applied_to_invoice'], $userId, ['invoice_id' => $invoice->id], true);
        });
    }

    /** @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $meta */
    private function transition(AppointmentDeposit $deposit, string $to, array $attributes, int|string|null $userId, array $meta, bool $alreadyLocked = false): AppointmentDeposit
    {
        $run = function () use ($deposit, $to, $attributes, $userId, $meta, $alreadyLocked): AppointmentDeposit {
            $locked = $alreadyLocked ? $deposit : $this->locked($deposit);
            if (! in_array($to, self::TRANSITIONS[$locked->status] ?? [], true)) {
                throw new DepositException('invalid_transition');
            }
            $from = $locked->status;
            $locked->forceFill([...$attributes, 'status' => $to])->save();
            $this->record('deposit.'.$to, $locked, ['from' => $from] + $meta, $userId);
            if ($to === AppointmentDeposit::REFUNDED) {
                $this->creditNotes->forDeposit($locked); // state record only: a DRAFT credit note, never a payout or a fiscal document
            }

            return $locked;
        };

        return $alreadyLocked ? $run() : DB::transaction($run);
    }

    private function locked(AppointmentDeposit $deposit): AppointmentDeposit
    {
        return AppointmentDeposit::query()->lockForUpdate()->findOrFail($deposit->id);
    }

    private function assertEnabled(AppointmentDeposit $deposit): void
    {
        if (! $this->feature->enabledFor($deposit->organization_id)) {
            throw new DepositException('feature_off');
        }
    }

    /** @param  array<string, mixed>  $meta */
    private function record(string $event, AppointmentDeposit $deposit, array $meta = [], int|string|null $userId = null): void
    {
        $this->audit->record($event, $deposit, ['appointment_id' => $deposit->appointment_id, 'amount' => $deposit->amount, 'currency' => $deposit->currency, 'resolution' => $deposit->resolution] + $meta, userId: $userId);
    }
}
