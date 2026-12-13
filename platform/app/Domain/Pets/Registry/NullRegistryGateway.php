<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

/**
 * Podrazumijevano i JEDINO što postoji dok se ne odabere registar (E-05). Garancije:
 *  1. nikad ne pravi mrežni poziv;
 *  2. `lookup()` vraća `unavailable`, nikad `found` ni `not_found` (nepodešen registar ne smije glumiti da čip ne postoji);
 *  3. prijava i verifikacija bacaju RegistryUnavailableException, pa pozivalac mora izričito obraditi "nije prijavljeno".
 */
final class NullRegistryGateway implements AnimalRegistryGateway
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

    public function lookup(string $microchip): RegistryLookupResult
    {
        return RegistryLookupResult::unavailable(self::IDENTIFIER);
    }

    public function reportOwnership(RegistryOwnershipChange $change): RegistryReceipt
    {
        throw new RegistryUnavailableException(self::IDENTIFIER);
    }

    public function verify(string $microchip): RegistryLookupResult
    {
        throw new RegistryUnavailableException(self::IDENTIFIER);
    }
}
