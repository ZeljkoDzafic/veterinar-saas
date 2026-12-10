<?php

namespace App\Domain\Notifications\Marketing;

use App\Models\MarketingConsent;
use App\Models\Owner;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use InvalidArgumentException;

/**
 * Jedina tačka upisa marketinškog pristanka (port iz dental-saas PX-13/PX-32).
 *
 * Mora se pozvati u kontekstu ambulante kojoj vlasnik pripada (HTTP middleware ili
 * `OrganizationRunner::run`). Pristanak je po ambulanti, vlasniku i namjeni; davanje je
 * idempotentno; opoziv postavlja `revoked_at` (red ostaje kao dokaz); svaka promjena ide u audit
 * bez ličnih podataka. `consents` (dijeljenje kartona) NIJE pravni osnov za marketing.
 */
class MarketingConsentService
{
    /** Verzija teksta po namjeni; mijenja se kad se promijeni tekst koji vlasnik prihvata. */
    public const NOTICE_VERSIONS = [
        MarketingConsent::PURPOSE_BIRTHDAY => 'birthday-v1',
        MarketingConsent::PURPOSE_RECALL => 'recall-v1',
    ];

    public function __construct(private readonly PrivacyAudit $audit) {}

    public function grant(Owner $owner, string $purpose, string $source, ?int $userId = null): MarketingConsent
    {
        if (! array_key_exists($purpose, self::NOTICE_VERSIONS)) {
            throw new InvalidArgumentException("Nepoznata namjena pristanka: {$purpose}");
        }

        if (! in_array($source, [MarketingConsent::SOURCE_PORTAL, MarketingConsent::SOURCE_PRACTICE], true)) {
            throw new InvalidArgumentException("Nepoznat izvor pristanka: {$source}");
        }

        if ($owner->anonymized_at !== null) {
            throw new InvalidArgumentException('Anonimizirani vlasnik ne može dati pristanak.');
        }

        $existing = $this->active($owner, $purpose);

        if ($existing instanceof MarketingConsent) {
            return $existing;
        }

        $consent = MarketingConsent::query()->withoutGlobalScope(TenantScope::class)->create([
            'organization_id' => $owner->organization_id,
            'owner_id' => $owner->id,
            'purpose' => $purpose,
            'source' => $source,
            'notice_version' => self::NOTICE_VERSIONS[$purpose],
            'recorded_by_user_id' => $userId,
            'granted_at' => now(),
        ]);

        $this->audit->record($owner->organization_id, 'marketing_consent.granted', $consent, [
            'purpose' => $purpose,
            'source' => $source,
            'notice_version' => $consent->notice_version,
        ], $userId);

        return $consent;
    }

    public function revoke(Owner $owner, string $purpose, string $source = MarketingConsent::SOURCE_PRACTICE, ?int $userId = null): bool
    {
        $consent = $this->active($owner, $purpose);

        return $consent instanceof MarketingConsent && $this->revokeConsent($consent, $source, $userId);
    }

    public function revokeConsent(MarketingConsent $consent, string $source, ?int $userId = null): bool
    {
        if ($consent->revoked_at !== null) {
            return false;
        }

        $consent->forceFill([
            'revoked_at' => now(),
            'revoke_source' => $source,
            'revoked_by_user_id' => $userId,
        ])->save();

        $this->audit->record($consent->organization_id, 'marketing_consent.revoked', $consent, [
            'purpose' => $consent->purpose,
            'source' => $source,
            'notice_version' => $consent->notice_version,
        ], $userId);

        return true;
    }

    public function active(Owner $owner, string $purpose): ?MarketingConsent
    {
        return MarketingConsent::query()
            ->withoutGlobalScope(TenantScope::class)
            ->active()
            ->where('organization_id', $owner->organization_id)
            ->where('owner_id', $owner->id)
            ->where('purpose', $purpose)
            ->first();
    }

    public function has(Owner $owner, string $purpose): bool
    {
        return $this->active($owner, $purpose) instanceof MarketingConsent;
    }
}
