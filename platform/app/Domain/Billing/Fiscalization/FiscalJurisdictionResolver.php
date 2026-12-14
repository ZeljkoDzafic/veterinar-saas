<?php

namespace App\Domain\Billing\Fiscalization;

use App\Models\Organization;
use App\Support\Geo\BosniaEntity;

/**
 * Jurisdikcija IZ ORGANIZACIJE (ne globalno): zasebno polje `organizations.fiscalization_jurisdiction` (rucni izbor ima prednost; kljucevi fbi, rs,
 * serbia, mk). Ako polje nije izabrano (NULL), za BiH se entitet izvodi iz izabranog grada (App\Support\Geo\BosniaEntity nad geo listom:
 * srp -> Republika Srpska, fbih -> Federacija BiH; Brcko i sve ostalo je nepodrzano). Bez izbora i bez grada jurisdikcija je neodrediva: FAIL-CLOSED, nikad se ne pretpostavlja
 * (ranije je kolona imala zadano `fbi`, sto je tiho dodjeljivalo Federaciju; migracija 0150 to uklanja).
 */
class FiscalJurisdictionResolver
{
    /**
     * @throws UnsupportedFiscalJurisdictionException
     */
    public function resolve(Organization $organization): FiscalJurisdiction
    {
        $stored = $organization->fiscalization_jurisdiction;
        $chosen = FiscalJurisdiction::fromStoredKey($stored);

        if ($chosen instanceof FiscalJurisdiction) {
            return $chosen;
        }

        if (is_string($stored) && trim($stored) !== '') {
            throw UnsupportedFiscalJurisdictionException::forOrganization($organization->id, $stored);
        }

        if (strtoupper((string) $organization->country_code) === 'BA' && $organization->city_id !== null) {
            return match (BosniaEntity::fiscalJurisdiction((int) $organization->city_id)) {
                'ba-srp' => FiscalJurisdiction::BosniaSrpska,
                'ba-fbih' => FiscalJurisdiction::BosniaFbih,
                default => throw UnsupportedFiscalJurisdictionException::forOrganization($organization->id, null),
            };
        }

        throw UnsupportedFiscalJurisdictionException::forOrganization($organization->id, null);
    }
}
