<?php

declare(strict_types=1);

namespace App\Domain\Billing\Payments;

use App\Models\AppointmentDeposit;

/**
 * E-02: JEDINA granica prema online platnom provajderu (Monri, Stripe...). Port obrasca iz termini-saas
 * (`PaymentGateway`, `NullPaymentGateway`, hosted/redirect integracija).
 *
 * PCI OBIM: svaka implementacija MORA biti hosted/redirect tip. Kartični podaci (PAN, CVV, datum) NIKAD ne prolaze kroz
 * našu aplikaciju, log ni bazu: `checkout()` vraća samo URL hostovane forme i našu referencu. Interfejs namjerno nema metodu
 * koja prima kartične podatke.
 *
 * Nijedna implementacija ne postoji u repou osim `NullPaymentGateway` (provajder, ugovor i ključevi su odluka/treća strana).
 * Ključevi dolaze isključivo iz okruženja i nikad iz repoa.
 */
interface PaymentGateway
{
    /** Stabilan kratki identifikator ('null', 'monri', 'stripe'); upisuje se u `appointment_deposits.provider`. */
    public function identifier(): string;

    /** Da li je provajder stvarno podešen. Null je uvijek false. */
    public function available(): bool;

    /**
     * Priprema hostovanu uplatu depozita (bez kartičnih podataka). `$reference` je NAŠA referenca koju provajder vraća u
     * callbacku (jedina veza callbacka i depozita).
     *
     * @throws PaymentGatewayUnavailableException kad provajder nije podešen
     */
    public function checkout(AppointmentDeposit $deposit, string $reference): GatewayCheckout;

    /** Da li ova integracija može vratiti novac provajderom (inače je povrat ručni korak). */
    public function supportsRefund(): bool;

    /**
     * @throws PaymentGatewayUnavailableException kad provajder nije podešen ili ne podržava povrat
     */
    public function refund(AppointmentDeposit $deposit): bool;
}
