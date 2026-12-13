<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

/** Potvrda registra o prijavi (vlastita referenca registra). */
final readonly class RegistryReceipt
{
    public function __construct(public string $gateway, public string $reference) {}
}
