<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

/**
 * E-05: JEDINA granica prema nacionalnom/regionalnom registru životinja i bazama mikročipova (treća strana).
 * Registar, njegov ugovor, pravni osnov za razmjenu podataka i API NISU odabrani (odluka/treća strana u
 * `.specify/specs/004-competitive-parity/tasks.md`), zato stvarna implementacija ne postoji: zadano je
 * `NullRegistryGateway` koji je FAIL-CLOSED (nikad mrežni poziv, nikad izmišljen "pronađen" odgovor).
 *
 * Šta smije proći kroz granicu: ISO 11784/11785 broj čipa, vrsta promjene i datum. Ime, kontakt i adresa vlasnika
 * NE idu kroz ovaj interfejs dok se ne odluči šta registar smije dobiti (ugovor o obradi, minimizacija).
 */
interface AnimalRegistryGateway
{
    /** Kratki stabilan identifikator provajdera ('null', kasnije npr. kôd nacionalnog registra). */
    public function identifier(): string;

    /** Da li je registar stvarno podešen i dostupan. Null gateway je uvijek false. */
    public function available(): bool;

    /** Traži čip u registru (samo broj čipa ulazi, rezultat nikad ne sadrži podatke vlasnika u našem modelu). */
    public function lookup(string $microchip): RegistryLookupResult;

    /**
     * Prijava vlasništva ili promjene vlasnika u registru.
     *
     * @throws RegistryUnavailableException kad registar nije podešen
     */
    public function reportOwnership(RegistryOwnershipChange $change): RegistryReceipt;

    /**
     * Provjera da li registar potvrđuje čip (verifikacija).
     *
     * @throws RegistryUnavailableException kad registar nije podešen
     */
    public function verify(string $microchip): RegistryLookupResult;
}
