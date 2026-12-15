<?php

namespace App\Domain\Billing\Fiscalization;

/**
 * Fiskalna jurisdikcija organizacije. U BiH je fiskalizacija ENTITETSKA: `ba-srp` = Republika Srpska (u organizaciji/fakturi spremljeno kao `rs`),
 * `ba-fbih` = Federacija BiH (spremljeno kao `fbi`). `serbia` je SRBIJA (ne Republika Srpska). Integrisan je samo `ba-srp` (OFS, iza platformskog
 * prekidaca); ostalo je fail-closed.
 */
enum FiscalJurisdiction: string
{
    case BosniaSrpska = 'ba-srp';
    case BosniaFbih = 'ba-fbih';
    case Serbia = 'serbia';
    case NorthMacedonia = 'mk';

    /** Vrijednost koja se cuva u organizations/invoices.fiscalization_jurisdiction (postojeci kljucevi: fbi, rs, serbia, mk). */
    public function storedKey(): string
    {
        return match ($this) {
            self::BosniaSrpska => 'rs',
            self::BosniaFbih => 'fbi',
            self::Serbia => 'serbia',
            self::NorthMacedonia => 'mk',
        };
    }

    public static function fromStoredKey(?string $key): ?self
    {
        return match (is_string($key) ? strtolower(trim($key)) : '') {
            'rs', 'ba-srp' => self::BosniaSrpska,
            'fbi', 'ba-fbih' => self::BosniaFbih,
            'serbia' => self::Serbia,
            'mk' => self::NorthMacedonia,
            default => null,
        };
    }
}
