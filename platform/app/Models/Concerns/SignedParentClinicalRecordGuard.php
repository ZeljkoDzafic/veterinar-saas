<?php

namespace App\Models\Concerns;

use App\Models\ClinicalRecord;

/**
 * VS-004 nastavak: specijalizovani zapisi (anestezija, kirurgija,
 * hospitalizacija) nemaju sopstveni potpis — nepromjenjivost nasljeđuju
 * od roditeljskog ClinicalRecord zapisa (Ustav §4).
 * Dok je roditelj u nacrtu, zapis se uređuje; kad se roditelj potpiše,
 * specijalizovani zapis se više ne može kreirati, mijenjati ni brisati —
 * ispravka ide novom verzijom roditeljskog zapisa.
 */
trait SignedParentClinicalRecordGuard
{
    protected static function bootSignedParentClinicalRecordGuard(): void
    {
        $assertMutable = function ($record) {
            $parentStatus = ClinicalRecord::withoutGlobalScopes()
                ->whereKey($record->clinical_record_id)
                ->value('status');

            if ($parentStatus === 'signed') {
                throw new \RuntimeException('Zapis pripada potpisanom kliničkom zapisu i nepromjenjiv je. Ispravka ide novom verzijom roditeljskog zapisa.');
            }
        };

        static::creating($assertMutable);
        static::updating($assertMutable);
        static::deleting($assertMutable);
    }
}
