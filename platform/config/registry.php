<?php

declare(strict_types=1);

/**
 * E-05: registar životinja / baza mikročipova (treća strana). NIJE odabran: nacionalni registar, pravni osnov za
 * razmjenu podataka, ugovor i API su odluka/treća strana (`.specify/specs/004-competitive-parity/tasks.md`, E-05).
 * Zato je jedini podržan `driver` => 'null' (`NullRegistryGateway`, FAIL-CLOSED: nikad mrežni poziv, nikad izmišljen
 * odgovor). Kad se registar odabere, novi adapter implementira `AnimalRegistryGateway` i ovdje dobija svoj `driver`,
 * bez promjene domena. U repou nema ključeva ni URL-ova registra.
 */
return [
    'driver' => env('ANIMAL_REGISTRY_DRIVER', 'null'),
];
