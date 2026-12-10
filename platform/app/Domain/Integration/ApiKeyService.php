<?php

namespace App\Domain\Integration;

use App\Models\ApiKey;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Izdavanje, rotacija i opoziv API ključeva ambulante (port iz dental-saas PX-43). Radi u
 * kontekstu ambulante (HTTP middleware ili `OrganizationRunner::run`).
 *
 * Format ključa: `mvk.<organization_id>.<key_id>.<tajna>`. Tajna se vraća JEDNOM i nikad ne ide u
 * audit, log ni bazu (samo SHA-256 i prefiks od 8 znakova). Dozvole su zatvorena lista; istek je
 * obavezan (najviše MAX_LIFETIME_DAYS); rotacija izdaje novi ključ istih dozvola, a stari važi
 * još ROTATION_GRACE_HOURS da klijent stigne da ga zamijeni.
 */
class ApiKeyService
{
    public const SCOPE_PRACTICE = 'practice:read';

    public const SCOPE_APPOINTMENTS = 'appointments:read';

    /** @var list<string> */
    public const SCOPES = [self::SCOPE_PRACTICE, self::SCOPE_APPOINTMENTS];

    public const MAX_LIFETIME_DAYS = 365;

    public const DEFAULT_LIFETIME_DAYS = 90;

    public const ROTATION_GRACE_HOURS = 24;

    public function __construct(private readonly PrivacyAudit $audit) {}

    /**
     * @param  list<string>  $scopes
     * @return array{key: ApiKey, secret: string} `secret` je jedini put do punog ključa
     */
    public function issue(int $organizationId, string $name, array $scopes, ?int $userId = null, int $lifetimeDays = self::DEFAULT_LIFETIME_DAYS, int $rateLimitPerMinute = 60, ?int $rotatedFromId = null): array
    {
        $name = trim($name);
        $scopes = array_values(array_unique($scopes));

        if ($name === '' || $scopes === [] || array_diff($scopes, self::SCOPES) !== []) {
            throw new InvalidArgumentException('Naziv i barem jedna poznata dozvola su obavezni.');
        }

        $secret = Str::random(48);

        $key = ApiKey::query()->withoutGlobalScope(TenantScope::class)->create([
            'organization_id' => $organizationId,
            'name' => mb_substr($name, 0, 80),
            'prefix' => substr($secret, 0, 8),
            'key_hash' => hash('sha256', $secret),
            'scopes' => $scopes,
            'rate_limit_per_minute' => max(1, min(600, $rateLimitPerMinute)),
            'expires_at' => now()->addDays(max(1, min(self::MAX_LIFETIME_DAYS, $lifetimeDays))),
            'created_by_user_id' => $userId,
            'rotated_from_id' => $rotatedFromId,
            'created_at' => now(),
        ]);

        $this->record($rotatedFromId === null ? 'api_key.created' : 'api_key.rotated', $key, $userId);

        return ['key' => $key, 'secret' => sprintf('mvk.%d.%d.%s', $organizationId, $key->id, $secret)];
    }

    /** @return array{key: ApiKey, secret: string} */
    public function rotate(ApiKey $old, ?int $userId = null): array
    {
        $new = $this->issue($old->organization_id, $old->name, $old->scopes, $userId, self::DEFAULT_LIFETIME_DAYS, $old->rate_limit_per_minute, $old->id);

        $grace = now()->addHours(self::ROTATION_GRACE_HOURS);

        if ($old->revoked_at === null && $old->expires_at->greaterThan($grace)) {
            $old->forceFill(['expires_at' => $grace])->save();
        }

        return $new;
    }

    public function revoke(ApiKey $key, ?int $userId = null): void
    {
        if ($key->revoked_at !== null) {
            return;
        }

        $key->forceFill(['revoked_at' => now()])->save();
        $this->record('api_key.revoked', $key, $userId);
    }

    private function record(string $event, ApiKey $key, ?int $userId): void
    {
        // Bez tajne i bez punog ključa: samo prefiks, dozvole i rok.
        $this->audit->record($key->organization_id, $event, $key, [
            'prefix' => $key->prefix,
            'scopes' => $key->scopes,
            'expires_at' => $key->expires_at->toIso8601String(),
        ], $userId);
    }
}
