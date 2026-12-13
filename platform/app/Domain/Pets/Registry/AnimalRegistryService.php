<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

use App\Domain\Clinical\AnimalChartService;
use App\Models\Animal;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;

/**
 * E-05: ponašanje prema registru bez ikakve pretpostavke o registru. Svaka radnja se audituje (bez broja čipa u
 * tekstu: samo id životinje, vrsta promjene i ishod). Kad registar nije dostupan, prijava se NE izgovara kao
 * poslana: bilježi se `animal.registry_report_skipped`, a ambulanta zna da je to ručni korak.
 */
final class AnimalRegistryService
{
    public function __construct(private readonly AnimalRegistryGateway $gateway, private readonly AuditLogger $audit) {}

    public function available(): bool
    {
        return $this->gateway->available();
    }

    public function lookup(string $microchip): RegistryLookupResult
    {
        $normalized = AnimalChartService::normalizeMicrochip($microchip);
        if ($normalized === null) {
            throw new \InvalidArgumentException('Mikročip mora imati tačno 15 cifara.');
        }

        return $this->gateway->lookup($normalized);
    }

    /**
     * Prijavljuje promjenu vlasništva registru ako je dostupan. Nikad ne baca zbog nedostupnog registra.
     *
     * @return 'reported'|'skipped'|'no_microchip'
     */
    public function reportOwnershipChange(Animal $animal, string $change, int|string|null $userId = null): string
    {
        $normalized = $animal->microchip !== null ? AnimalChartService::normalizeMicrochip($animal->microchip) : null;
        if ($normalized === null) {
            return 'no_microchip';
        }

        try {
            $receipt = $this->gateway->reportOwnership(new RegistryOwnershipChange($normalized, $change, CarbonImmutable::now()));
        } catch (RegistryUnavailableException $e) {
            $this->audit->record('animal.registry_report_skipped', $animal, ['change' => $change, 'reason' => 'registry_unavailable', 'gateway' => $e->gateway], userId: $userId);

            return 'skipped';
        }

        $this->audit->record('animal.registry_reported', $animal, ['change' => $change, 'gateway' => $receipt->gateway, 'reference' => $receipt->reference], userId: $userId);

        return 'reported';
    }
}
