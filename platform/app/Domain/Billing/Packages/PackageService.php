<?php

declare(strict_types=1);

namespace App\Domain\Billing\Packages;

use App\Domain\Billing\CreditNoteRecorder;
use App\Domain\Billing\DepositsPackagesFeature;
use App\Domain\Scheduling\AppointmentStatuses;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Owner;
use App\Models\OwnerPackage;
use App\Models\OwnerPackageRedemption;
use App\Models\Payment;
use App\Models\ServicePackage;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * E-02 / ADR-0021: prepaid paketi usluga (npr. vakcinacioni paket ili 5 pregleda). JEDINO mjesto koje mijenja stanje
 * `owner_packages` i `owner_package_redemptions`.
 *
 *  - Kupovina (`sell`): snimak kataloga (naziv, usluge, seanse), račun-NACRT sa jednom stavkom paketa (veza `invoice_id`;
 *    izdavanje i fiskalizacija idu postojećim tokom računa, ovdje se NE fiskalizuje ništa) i status `pending_payment`.
 *  - Uplata (`confirmPayment`): evidencija uplate na računu, aktivacija i istek (`validity_days`).
 *  - Iskorištavanje (`redeem`): jedna seansa po terminu, samo za usluge paketa, istog vlasnika, aktivan i neistekao paket.
 *    Otkazan termin vraća seansu (`reconcileAppointment`); no-show je troši (konfiguracija `deposits.package.*`).
 *  - Istek (`expireDue`) i povrat (`refund`): pravila povrata su konfiguracija (`config/deposits.php`, kolone paketa);
 *    povrat novca je RUČNI korak (kreditna nota / fiskalni storno je odluka ambulante, NEPOTVRĐENO).
 * Cijene nisu u kodu: paket bez cijene se ne može prodati. PDV je `service_packages.vat_rate` (null = 0 na stavci,
 * NEPOTVRĐENO: porezni tretman paketa je odluka računovodstva).
 */
final class PackageService
{
    public function __construct(private readonly AuditLogger $audit, private readonly DepositsPackagesFeature $feature, private readonly CreditNoteRecorder $creditNotes) {}

    /**
     * @throws PackageException
     */
    public function sell(Owner $owner, ServicePackage $package, int|string|null $userId = null): OwnerPackage
    {
        $this->assertEnabled($package->organization_id);
        if (! $package->isSellable()) {
            throw new PackageException($package->price === null ? 'no_price' : 'not_sellable');
        }
        if ($owner->organization_id !== $package->organization_id) {
            throw new PackageException('owner_mismatch');
        }

        return DB::transaction(function () use ($owner, $package, $userId): OwnerPackage {
            $net = round((float) $package->price, 2);
            $vat = $package->vat_rate !== null ? round($net * (float) $package->vat_rate / 100, 2) : 0.0;
            $invoice = Invoice::create([
                'organization_id' => $package->organization_id,
                'owner_id' => $owner->id,
                // Privremena oznaka nacrta: redoslijed i format brojeva računa je odluka ambulante (NEPOTVRĐENO).
                'invoice_number' => 'PAK-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'type' => 'standard',
                'status' => 'draft',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->toDateString(),
                'subtotal' => $net, 'vat_amount' => $vat, 'total' => round($net + $vat, 2),
                'paid_amount' => 0,
                'currency' => $package->currency,
                'line_items' => [[
                    'id' => (string) Str::uuid(), 'type' => 'package', 'description' => $package->name, 'quantity' => 1,
                    'unit_price' => $net, 'vat_rate' => $package->vat_rate !== null ? (float) $package->vat_rate : 0.0, 'net' => $net, 'vat' => $vat,
                ]],
                'created_by' => $userId,
            ]);

            $purchase = OwnerPackage::create([
                'organization_id' => $package->organization_id,
                'owner_id' => $owner->id,
                'service_package_id' => $package->id,
                'name' => $package->name,
                'service_ids' => array_values($package->service_ids),
                'sessions_total' => $package->sessions,
                'sessions_used' => 0,
                'price_paid' => round($net + $vat, 2),
                'currency' => $package->currency,
                'status' => OwnerPackage::PENDING_PAYMENT,
                'refundable' => $package->refundable,
                'refund_window_days' => $package->refund_window_days,
                'purchased_at' => now(),
                'invoice_id' => $invoice->id,
                'created_by_user_id' => $userId,
            ]);
            $this->record('package.sold', $purchase, ['package_id' => $package->id, 'invoice_id' => $invoice->id], $userId);

            return $purchase;
        });
    }

    /**
     * Uplata paketa: račun se izdaje (ako je nacrt) i na njemu se evidentira uplata, paket postaje aktivan.
     *
     * @throws PackageException
     */
    public function confirmPayment(OwnerPackage $purchase, string $method, User $user): OwnerPackage
    {
        $this->assertEnabled($purchase->organization_id);
        if (! in_array($method, ['cash', 'card', 'bank_transfer', 'other'], true)) {
            throw new PackageException('invalid_method');
        }

        return DB::transaction(function () use ($purchase, $method, $user): OwnerPackage {
            $locked = OwnerPackage::query()->lockForUpdate()->findOrFail($purchase->id);
            if ($locked->status !== OwnerPackage::PENDING_PAYMENT) {
                throw new PackageException('not_pending_payment');
            }

            $invoice = $locked->invoice_id !== null ? Invoice::query()->lockForUpdate()->find($locked->invoice_id) : null;
            if ($invoice instanceof Invoice) {
                if ($invoice->status === 'draft') {
                    $invoice->issue($user);
                }
                $amount = round($invoice->total - $invoice->paid_amount, 2);
                if ($amount > 0) {
                    Payment::create([
                        'organization_id' => $locked->organization_id, 'invoice_id' => $invoice->id, 'owner_id' => $locked->owner_id,
                        'payment_number' => 'PKG-'.$locked->id, 'amount' => $amount, 'currency' => $invoice->currency, 'method' => $method,
                        'status' => 'completed', 'paid_at' => now(), 'metadata' => ['owner_package_id' => $locked->id],
                    ]);
                    $invoice->recordPayment($amount, $user);
                }
            }

            $now = CarbonImmutable::now();
            $days = $locked->service_package_id !== null ? ServicePackage::withTrashed()->whereKey($locked->service_package_id)->value('validity_days') : null;
            $locked->forceFill([
                'status' => OwnerPackage::ACTIVE, 'activated_at' => $now,
                'expires_at' => is_numeric($days) && (int) $days > 0 ? $now->addDays((int) $days) : null,
            ])->save();
            $this->record('package.activated', $locked, ['method' => $method], $user->id);

            return $locked;
        });
    }

    /**
     * Aktivni, neistekli paketi vlasnika koji pokrivaju uslugu i imaju slobodnu seansu (najraniji istek prvi).
     *
     * @return list<OwnerPackage>
     */
    public function usableFor(Owner $owner, int $serviceId): array
    {
        return OwnerPackage::query()->where('owner_id', $owner->id)->where('status', OwnerPackage::ACTIVE)
            ->whereColumn('sessions_used', '<', 'sessions_total')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByRaw('expires_at asc nulls last')->orderBy('id')->get()
            ->filter(fn (OwnerPackage $p) => in_array($serviceId, array_map('intval', $p->service_ids), true))->values()->all();
    }

    /**
     * Iskorištava jednu seansu za termin.
     *
     * @throws PackageException
     */
    public function redeem(OwnerPackage $purchase, Appointment $appointment, int|string|null $userId = null): OwnerPackageRedemption
    {
        $this->assertEnabled($purchase->organization_id);

        try {
            return DB::transaction(function () use ($purchase, $appointment, $userId): OwnerPackageRedemption {
                $locked = OwnerPackage::query()->lockForUpdate()->findOrFail($purchase->id);
                if (intval($locked->organization_id) !== intval($appointment->organization_id) || intval($locked->owner_id) !== intval($appointment->owner_id)) {
                    throw new PackageException('owner_mismatch');
                }
                if ($locked->status === OwnerPackage::EXHAUSTED || ($locked->status === OwnerPackage::ACTIVE && $locked->sessions_used >= $locked->sessions_total)) {
                    throw new PackageException('exhausted');
                }
                if ($locked->status !== OwnerPackage::ACTIVE) {
                    throw new PackageException('not_active');
                }
                if ($locked->expires_at !== null && $locked->expires_at->lessThanOrEqualTo(now())) {
                    throw new PackageException('expired');
                }
                if (! in_array(intval($appointment->service_id), array_map('intval', $locked->service_ids), true)) {
                    throw new PackageException('service_not_covered');
                }
                if (in_array($appointment->status, [...AppointmentStatuses::CANCELLED_KINDS, AppointmentStatuses::NO_SHOW], true)) {
                    throw new PackageException('appointment_closed');
                }

                $redemption = OwnerPackageRedemption::create([
                    'organization_id' => $locked->organization_id, 'owner_package_id' => $locked->id, 'appointment_id' => $appointment->id,
                    'redeemed_at' => now(), 'redeemed_by_user_id' => $userId,
                ]);
                $locked->forceFill([
                    'sessions_used' => $locked->sessions_used + 1,
                    'status' => $locked->sessions_used + 1 >= $locked->sessions_total ? OwnerPackage::EXHAUSTED : OwnerPackage::ACTIVE,
                ])->save();
                $this->record('package.redeemed', $locked, ['appointment_id' => $appointment->id, 'left' => $locked->sessionsLeft()], $userId);

                return $redemption;
            });
        } catch (UniqueConstraintViolationException) {
            throw new PackageException('already_redeemed');
        }
    }

    /**
     * Pri zakazivanju: ako vlasnik ima aktivan paket koji pokriva uslugu, jedna seansa se iskorištava odmah (najraniji istek
     * prvi). Otkazan termin je vraća (`reconcileAppointment`). Isključivo kroz `deposits.package.auto_redeem`; nikad ne baca.
     */
    public function autoRedeem(Appointment $appointment): ?OwnerPackageRedemption
    {
        if (! $this->feature->enabledFor($appointment->organization_id) || ! config('deposits.package.auto_redeem', true)
            || ! in_array($appointment->status, [AppointmentStatuses::REQUESTED, AppointmentStatuses::HELD, AppointmentStatuses::CONFIRMED], true)) {
            return null;
        }
        $owner = Owner::query()->find($appointment->owner_id);
        if (! $owner instanceof Owner) {
            return null;
        }
        foreach ($this->usableFor($owner, intval($appointment->service_id)) as $package) {
            try {
                return $this->redeem($package, $appointment);
            } catch (PackageException) {
                continue; // next package (e.g. exhausted by a concurrent booking)
            }
        }

        return null;
    }

    /** Poništava seansu (otkazan termin ili ispravka). Paket se vraća u `active` ako nije istekao. */
    public function reverse(OwnerPackageRedemption $redemption, string $reason, int|string|null $userId = null): void
    {
        DB::transaction(function () use ($redemption, $reason, $userId): void {
            $row = OwnerPackageRedemption::query()->lockForUpdate()->findOrFail($redemption->id);
            if ($row->reversed_at !== null) {
                return;
            }
            $package = OwnerPackage::query()->lockForUpdate()->findOrFail($row->owner_package_id);
            $row->forceFill(['reversed_at' => now(), 'reversed_reason' => Str::limit($reason, 30, '')])->save();
            $used = max(0, $package->sessions_used - 1);
            $expired = $package->expires_at !== null && $package->expires_at->lessThanOrEqualTo(now());
            $package->forceFill([
                'sessions_used' => $used,
                'status' => in_array($package->status, [OwnerPackage::EXHAUSTED, OwnerPackage::ACTIVE], true) ? ($expired ? OwnerPackage::EXPIRED : OwnerPackage::ACTIVE) : $package->status,
            ])->save();
            $this->record('package.redemption_reversed', $package, ['reason' => $reason, 'left' => $package->sessionsLeft()], $userId);
        });
    }

    /** Otkazan termin vraća seansu; no-show je troši (`deposits.package.no_show_consumes_session`, zadano da). */
    public function reconcileAppointment(Appointment $appointment): int
    {
        if (! $this->feature->enabledFor($appointment->organization_id)) {
            return 0;
        }
        $returns = in_array($appointment->status, AppointmentStatuses::CANCELLED_KINDS, true)
            || ($appointment->status === AppointmentStatuses::NO_SHOW && ! config('deposits.package.no_show_consumes_session', true));
        if (! $returns) {
            return 0;
        }

        $n = 0;
        OwnerPackageRedemption::query()->where('appointment_id', $appointment->id)->whereNull('reversed_at')->each(function (OwnerPackageRedemption $r) use ($appointment, &$n): void {
            $this->reverse($r, 'appointment_'.$appointment->status);
            $n++;
        });

        return $n;
    }

    /** Aktivni paketi kojima je istekao rok postaju `expired` (neiskorištene seanse propadaju; povrat je zaseban zahtjev). */
    public function expireDue(): int
    {
        $n = 0;
        OwnerPackage::query()->where('status', OwnerPackage::ACTIVE)->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->orderBy('id')->each(function (OwnerPackage $p) use (&$n): void {
                if (! $this->feature->enabledFor($p->organization_id)) {
                    return;
                }
                $p->forceFill(['status' => OwnerPackage::EXPIRED])->save();
                $this->record('package.expired', $p, ['left' => $p->sessionsLeft()]);
                $n++;
            });

        return $n;
    }

    /**
     * Iznos povrata po pravilu (null = povrat nije moguć): paket mora biti aktivan, povrativ, unutar roka od kupovine, sa
     * neiskorištenim seansama; iznos je srazmjeran neiskorištenim seansama.
     */
    public function refundableAmount(OwnerPackage $purchase, ?CarbonImmutable $at = null): ?string
    {
        $at ??= CarbonImmutable::now();
        $window = $purchase->refund_window_days ?? (int) config('deposits.package.refund_window_days', 14);
        if ($purchase->status !== OwnerPackage::ACTIVE || ! $purchase->refundable || $purchase->price_paid === null || $purchase->sessionsLeft() <= 0
            || $at->greaterThan(CarbonImmutable::instance($purchase->purchased_at)->addDays($window))) {
            return null;
        }

        return number_format(round((float) $purchase->price_paid * $purchase->sessionsLeft() / $purchase->sessions_total, 2), 2, '.', '');
    }

    /**
     * Povrat paketa po pravilu. Novac se vraća RUČNO (ovo samo evidentira iznos, status i audit).
     *
     * @throws PackageException
     */
    public function refund(OwnerPackage $purchase, int|string|null $userId = null): OwnerPackage
    {
        $this->assertEnabled($purchase->organization_id);

        return DB::transaction(function () use ($purchase, $userId): OwnerPackage {
            $locked = OwnerPackage::query()->lockForUpdate()->findOrFail($purchase->id);
            $amount = $this->refundableAmount($locked);
            if ($amount === null) {
                throw new PackageException($locked->status === OwnerPackage::ACTIVE ? 'not_refundable' : 'not_active');
            }
            $locked->forceFill(['status' => OwnerPackage::REFUNDED, 'refunded_at' => now(), 'refund_amount' => $amount])->save();
            $this->record('package.refunded', $locked, ['refund_amount' => $amount, 'manual' => true], $userId);
            $this->creditNotes->forPackage($locked); // state record only: a DRAFT credit note, never a payout or a fiscal document

            return $locked;
        });
    }

    private function assertEnabled(int|string $organizationId): void
    {
        if (! $this->feature->enabledFor($organizationId)) {
            throw new PackageException('feature_off');
        }
    }

    /** @param  array<string, mixed>  $meta */
    private function record(string $event, OwnerPackage $purchase, array $meta = [], int|string|null $userId = null): void
    {
        $this->audit->record($event, $purchase, ['owner_id' => $purchase->owner_id, 'sessions_total' => $purchase->sessions_total, 'sessions_used' => $purchase->sessions_used] + $meta, userId: $userId);
    }
}
