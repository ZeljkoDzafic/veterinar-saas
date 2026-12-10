<?php

namespace App\Support\Privacy;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Tanak upis privatnosnih događaja u postojeću `audit_logs` (append-only). Mora se pozvati unutar
 * `OrganizationRunner::run()` (RLS WITH CHECK traži organization_id = kontekst).
 *
 * Metapodaci NIKAD ne nose lične podatke, tajne ni potpisane linkove (AGENTS.md pravilo 7): samo
 * brojači, namjena, verzija teksta, prefiks ključa. Kad sigurnosna grana uvede audit servis
 * (`app/Support/Audit`), zamjena je u ovoj klasi.
 */
class PrivacyAudit
{
    /** @param array<string, scalar|array<array-key, scalar|null>|null> $metadata */
    public function record(int $organizationId, string $event, Model $entity, array $metadata = [], ?int $userId = null): void
    {
        AuditLog::query()->create([
            'organization_id' => $organizationId,
            'event_type' => $event,
            'entity_type' => $entity::class,
            'entity_id' => (int) $entity->getKey(),
            'user_id' => $userId,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
