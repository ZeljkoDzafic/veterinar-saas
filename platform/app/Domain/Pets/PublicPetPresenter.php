<?php

namespace App\Domain\Pets;

use App\Models\Animal;
use App\Models\Organization;

/**
 * Jedino mjesto koje određuje šta se o ljubimcu i ambulanti javno izlaže (izgubljeni ljubimac, QR
 * profil). ALLOW-LISTA: vrsta, rasa, boja, spol, a samo uz opt-in vlasnika ime i mikročip. Nikad
 * podaci vlasnika (ime, telefon, adresa), koordinate, fotografije, klinički podaci ni interni ID-evi.
 * Kontakt je telefon ambulante (poslovni, javni podatak iz direktorijuma).
 */
final class PublicPetPresenter
{
    /** @return array<string, mixed> */
    public static function pet(Animal $animal, bool $showName, bool $showMicrochip = false): array
    {
        $out = [
            'species' => $animal->species?->code,
            'species_name' => self::localized($animal->species?->name, $animal->species?->code),
            'breed' => self::localized($animal->breed?->name, null),
            'color' => $animal->color,
            'sex' => $animal->sex,
        ];
        if ($showName) {
            $out['name'] = $animal->name;
        }
        if ($showMicrochip && $animal->microchip !== null) {
            $out['microchip'] = $animal->microchip;
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public static function practice(?Organization $org): ?array
    {
        return $org === null ? null : ['name' => $org->name, 'city' => $org->city, 'phone' => $org->phone];
    }

    private static function localized(mixed $names, ?string $fallback): ?string
    {
        if (is_string($names)) {
            return $names;
        }
        if (is_array($names) && $names !== []) {
            $first = reset($names);

            return $names[app()->getLocale()] ?? $names['bs'] ?? $names['sr'] ?? (is_string($first) ? $first : $fallback);
        }

        return $fallback;
    }
}
