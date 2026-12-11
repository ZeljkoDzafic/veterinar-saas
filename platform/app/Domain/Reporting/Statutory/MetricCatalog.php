<?php

namespace App\Domain\Reporting\Statutory;

/**
 * Metrike koje sistem stvarno ima. Šablon smije referencirati SAMO ove ključeve; nova metrika se
 * dodaje ovdje uz test, ne izmišljanjem u šablonu.
 */
final class MetricCatalog
{
    /** @var list<string> */
    public const SCALAR = ['completed_visits', 'new_animals', 'no_shows', 'cancelled', 'cancelled_justified', 'cancelled_by_vet', 'slot_exceeded'];

    /** @var list<string> */
    public const VACCINATIONS = ['vaccine', 'count', 'animals'];

    /** @var list<string> */
    public const SPECIES = ['species', 'animals', 'visits'];

    /** @return list<string> */
    public static function for(string $kind): array
    {
        return match ($kind) {
            'scalar' => self::SCALAR,
            'vaccinations' => self::VACCINATIONS,
            'species' => self::SPECIES,
            default => [],
        };
    }
}
