<?php

declare(strict_types=1);

namespace App\Domain\Billing\Payments;

use App\Models\AppointmentDeposit;

/**
 * Podrazumijevano i jedino što postoji dok se ne odabere provajder. FAIL-CLOSED: nikad mrežni poziv, nikad izmišljen URL
 * uplate, nikad "uspješan" povrat. Zato online uplata kroz Null ostaje nemoguća, a depozit se plaća na recepciji i evidentira
 * ručno (`DepositService::markPaid`). Nema callback rute: nepodešen provajder ne smije imati endpoint koji potvrđuje uplate.
 */
final class NullPaymentGateway implements PaymentGateway
{
    public const string IDENTIFIER = 'null';

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function available(): bool
    {
        return false;
    }

    public function checkout(AppointmentDeposit $deposit, string $reference): GatewayCheckout
    {
        throw new PaymentGatewayUnavailableException(self::IDENTIFIER);
    }

    public function supportsRefund(): bool
    {
        return false;
    }

    public function refund(AppointmentDeposit $deposit): bool
    {
        throw new PaymentGatewayUnavailableException(self::IDENTIFIER);
    }
}
