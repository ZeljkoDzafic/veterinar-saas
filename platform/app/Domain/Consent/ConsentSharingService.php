<?php

namespace App\Domain\Consent;

use App\Models\Animal;
use App\Models\Consent;
use App\Models\Owner;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Dijeljenje kartona životinje između ambulanti uz saglasnost vlasnika (Ustav §2; port obrasca
 * `ConsentGrantService` iz dental-saas T403, prilagođen postojećoj šemi).
 *
 * Mapiranje (003 data-model.md): `consent_grant` = red u `consents` ambulante koja drži karton
 * (izvor). Jedan red po kategoriji (`purpose` = vrsta podataka), primalac je u `granted_to`
 * ([{organization_id}]), a istek je OBAVEZAN (`expires_at`, najviše MAX_DAYS). Svrha pristupa i
 * način davanja su u `metadata`. Opoziv postavlja status `revoked` i odmah blokira novo čitanje;
 * ne dira već nastalu dokumentaciju ambulante.
 *
 * Audit ide u `audit_logs` (ne u `consent_audit_log`: ta tabela nema politiku za aplikativnu rolu,
 * AUDIT-2026-12 S3) i ne sadrži klinički sadržaj.
 *
 * Servis radi u kontekstu IZVORNE ambulante (HTTP middleware ili `OrganizationRunner::run`) i
 * ne zavisi od načina razrješavanja tenanta, pa radi prije i poslije sigurnosne grane. Ko smije
 * pozvati grant/revoke (staff izvora ili sam vlasnik kroz portal) odlučuje pozivalac/politika;
 * TODO nakon sigurnosne grane: Policy + portal endpoint (tasks.md E-03).
 */
class ConsentSharingService
{
    /** Kategorije koje se mogu dijeliti (vrijednosti `consents.purpose`). */
    public const CATEGORIES = ['clinical_record', 'vaccinations', 'medications', 'lab_results'];

    public const PURPOSES = ['continuity_of_care', 'referral', 'second_opinion'];

    public const DEFAULT_DAYS = 90;

    public const MAX_DAYS = 365;

    public const NOTICE_VERSION = 'share-v1';

    public function __construct(
        private readonly OrganizationRunner $runner,
        private readonly PrivacyAudit $audit,
    ) {}

    /**
     * @param  list<string>  $categories
     * @return Collection<int, Consent>
     */
    public function grant(
        Owner $owner,
        Animal $animal,
        int $recipientOrganizationId,
        array $categories,
        string $purpose,
        ?CarbonImmutable $validUntil = null,
        string $via = 'in_practice',
        ?int $userId = null,
    ): Collection {
        $categories = array_values(array_unique($categories));

        if ($categories === [] || array_diff($categories, self::CATEGORIES) !== []) {
            throw new InvalidArgumentException('Saglasnost mora navesti poznate kategorije.');
        }

        if (! in_array($purpose, self::PURPOSES, true)) {
            throw new InvalidArgumentException("Nepoznata svrha dijeljenja: {$purpose}");
        }

        if ($animal->organization_id !== $owner->organization_id || $animal->owner_id !== $owner->id) {
            throw new InvalidArgumentException('Životinja ne pripada vlasniku u ovoj ambulanti.');
        }

        if ($owner->anonymized_at !== null) {
            throw new InvalidArgumentException('Anonimizirani vlasnik ne može dati saglasnost.');
        }

        if ($recipientOrganizationId === $animal->organization_id || ! $this->organizationIsActive($recipientOrganizationId)) {
            throw new InvalidArgumentException('Primalac mora biti druga, aktivna ambulanta.');
        }

        $now = CarbonImmutable::now();
        $validUntil ??= $now->addDays(self::DEFAULT_DAYS);

        if ($validUntil->lessThanOrEqualTo($now) || $validUntil->greaterThan($now->addDays(self::MAX_DAYS))) {
            throw new InvalidArgumentException('Istek mora biti u budućnosti i najviše '.self::MAX_DAYS.' dana.');
        }

        $grants = new Collection;

        foreach ($categories as $category) {
            $existing = $this->activeFor($animal->id, $recipientOrganizationId, $category);

            $grant = $existing ?? Consent::query()->withoutGlobalScope(TenantScope::class)->create([
                'organization_id' => $animal->organization_id,
                'owner_id' => $owner->id,
                'animal_id' => $animal->id,
                'purpose' => $category,
                'status' => 'active',
                'granted_to' => [['organization_id' => $recipientOrganizationId]],
                'granted_at' => $now,
                'expires_at' => $validUntil,
                'granted_by' => $userId,
                'consent_form_version' => self::NOTICE_VERSION,
                'metadata' => ['kind' => 'cross_clinic_share', 'access_purpose' => $purpose, 'via' => $via],
            ]);

            if ($existing === null) {
                $this->audit->record($animal->organization_id, 'consent_grant.granted', $grant, [
                    'recipient_organization_id' => $recipientOrganizationId,
                    'category' => $category,
                    'access_purpose' => $purpose,
                    'via' => $via,
                    'expires_at' => $validUntil->toIso8601String(),
                ], $userId);
            }

            $grants->push($grant);
        }

        return $grants;
    }

    public function revoke(Consent $grant, ?int $userId = null, string $reason = 'owner_revoked'): bool
    {
        if ($grant->status !== 'active' || ! $this->isShare($grant)) {
            return false;
        }

        $grant->forceFill(['status' => 'revoked', 'revoked_at' => now(), 'revocation_reason' => $reason])->save();

        $this->audit->record($grant->organization_id, 'consent_grant.revoked', $grant, [
            'recipient_organization_id' => $this->recipientOf($grant),
            'category' => $grant->purpose,
            'reason' => $reason,
        ], $userId);

        return true;
    }

    /** Označava istekle saglasnosti (pristup je blokiran i prije ovoga: čitač provjerava `expires_at`). Za jednu ambulantu. */
    public function expireDue(int $organizationId): int
    {
        $expired = Consent::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->where('metadata->kind', 'cross_clinic_share')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expired as $grant) {
            $grant->forceFill(['status' => 'expired'])->save();
            $this->audit->record($organizationId, 'consent_grant.expired', $grant, [
                'recipient_organization_id' => $this->recipientOf($grant),
                'category' => $grant->purpose,
            ]);
        }

        return $expired->count();
    }

    /** Aktivna saglasnost: izvor, primalac, životinja, kategorija; važeća po statusu i roku. */
    public function activeFor(int $animalId, int $recipientOrganizationId, string $category): ?Consent
    {
        return Consent::query()->withoutGlobalScope(TenantScope::class)
            ->where('animal_id', $animalId)
            ->where('purpose', $category)
            ->where('status', 'active')
            ->where('metadata->kind', 'cross_clinic_share')
            ->whereRaw("(granted_to->0->>'organization_id')::bigint = ?", [$recipientOrganizationId])
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Šta je podijeljeno SA primaocem. `consents` je pod RLS-om izvorne ambulante, pa se čita u
     * kontekstu svake ambulante posebno (O(broj ambulanti)); kad sigurnosna grana uvede politiku
     * "primalac vidi saglasnosti upućene sebi", ovo postaje jedan upit.
     *
     * @return list<array{source_organization_id: int, animal_id: int, categories: list<string>, expires_at: string}>
     */
    public function sharedWith(int $recipientOrganizationId): array
    {
        // One query: the recipient policy on `consents` (migration 0043) exposes only active,
        // unexpired cross-clinic shares addressed to the practice in the current context.
        $rows = $this->runner->run($recipientOrganizationId, fn () => Consent::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', '!=', $recipientOrganizationId)
            ->where('status', 'active')
            ->where('metadata->kind', 'cross_clinic_share')
            ->whereRaw("(granted_to->0->>'organization_id')::bigint = ?", [$recipientOrganizationId])
            ->where('expires_at', '>', now())
            ->get(['organization_id', 'animal_id', 'purpose', 'expires_at']));

        $out = [];
        foreach ($rows->groupBy(fn ($r) => $r->organization_id.':'.$r->animal_id) as $group) {
            $first = $group->first();
            $out[] = [
                'source_organization_id' => (int) $first->organization_id,
                'animal_id' => (int) $first->animal_id,
                'categories' => $group->pluck('purpose')->sort()->values()->all(),
                'expires_at' => (string) $group->min('expires_at'),
            ];
        }

        return $out;
    }

    public function recipientOf(Consent $grant): ?int
    {
        $id = $grant->granted_to[0]['organization_id'] ?? null;

        return $id === null ? null : (int) $id;
    }

    public function isShare(Consent $grant): bool
    {
        return ($grant->metadata['kind'] ?? null) === 'cross_clinic_share';
    }

    private function organizationIsActive(int $organizationId): bool
    {
        return $this->runner->organizationIsActive($organizationId);
    }
}
