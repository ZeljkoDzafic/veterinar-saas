<?php

namespace App\Domain\Billing\Fiscalization;

use RuntimeException;

/** Jurisdikcija organizacije se ne moze odrediti ili nije podrzana: fiskalizacija pada (fail-closed), nikad se ne pretpostavlja. */
class UnsupportedFiscalJurisdictionException extends RuntimeException
{
    public static function forOrganization(int|string|null $organizationId, ?string $stored): self
    {
        return new self(sprintf('Fiskalna jurisdikcija nije odrediva (organizacija=%s, vrijednost=%s).', (string) ($organizationId ?? '-'), $stored ?? '-'));
    }
}
