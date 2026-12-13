<?php

declare(strict_types=1);

namespace App\Domain\Billing\Payments;

/** Hostovana forma provajdera: URL i naša referenca. Nikad kartični podatak. */
final readonly class GatewayCheckout
{
    public function __construct(public string $gateway, public string $url, public string $reference) {}
}
