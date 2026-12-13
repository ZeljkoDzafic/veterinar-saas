<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

use Carbon\CarbonImmutable;

/**
 * Šta se prijavljuje registru: čip, vrsta promjene i datum. Namjerno BEZ imena, kontakta i adrese vlasnika (vidi
 * interfejs): šta registar smije dobiti je odluka i ugovor, ne kôd.
 */
final readonly class RegistryOwnershipChange
{
    public const string REGISTRATION = 'registration';

    public const string TRANSFER = 'transfer';

    public function __construct(public string $microchip, public string $change, public CarbonImmutable $effectiveOn) {}
}
