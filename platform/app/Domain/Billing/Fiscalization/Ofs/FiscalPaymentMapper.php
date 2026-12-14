<?php

namespace App\Domain\Billing\Fiscalization\Ofs;

use App\Support\Fiscal\FiscalPaymentType;

/**
 * `payments.method` -> OFS paymentType. Kartica (Monri/Stripe) je `Card`; bankovni prenos `WireTransfer`; mobilno placanje `MobileMoney`; osiguranje i ostalo `Other`
 * (potvrditi sa OFS/PURS) [PROVJERA]. Depozit i paket (avans) ne idu kroz outbox (FiscalAdvanceGuard).
 */
class FiscalPaymentMapper
{
    public static function map(?string $method): FiscalPaymentType
    {
        return match ($method) {
            'cash' => FiscalPaymentType::Cash,
            'card' => FiscalPaymentType::Card,
            'bank_transfer' => FiscalPaymentType::WireTransfer,
            'mobile' => FiscalPaymentType::MobileMoney,
            default => FiscalPaymentType::Other,
        };
    }
}
