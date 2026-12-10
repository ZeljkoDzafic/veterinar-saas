<?php

namespace App\Support\Audit;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes the append-only audit trail (audit_logs). NOT an application log (AGENTS rule 7):
 * it never receives clinical text, symptom descriptions, plaintext secrets, OTPs, tokens or
 * signed URLs, and change events carry field NAMES only, never values.
 *
 * The write is an INSERT in the caller's transaction, so a business change and its audit row
 * commit or roll back together. UPDATE/DELETE/TRUNCATE are blocked by trigger and privileges.
 */
class AuditLogger
{
    /** Keys (substring match, case-insensitive) whose values never reach the audit trail. */
    private const DENIED_FRAGMENTS = [
        'password', 'secret', 'token', 'otp', 'code', 'signature', 'signed_url', 'authorization',
        'anamnes', 'symptom', 'description', 'diagnos', 'note', 'content', 'body', 'text',
        'phone', 'email', 'address', 'tax_id', 'lat', 'lng', 'coordinate', 'location',
    ];

    public function __construct(private readonly TenantContext $tenants) {}

    /**
     * @param  array<string, mixed>  $metadata  scrubbed before write
     */
    public function record(
        string $eventType,
        ?Model $subject = null,
        array $metadata = [],
        int|string|null $organizationId = null,
        int|string|null $userId = null,
        string|int|null $entityId = null,
        ?string $entityType = null,
    ): void {
        $organizationId ??= $subject?->getAttribute('organization_id') ?? $this->tenants->getTenantId();

        $correlation = request()->headers->get('X-Correlation-ID');

        DB::table('audit_logs')->insert([
            'organization_id' => $organizationId !== null && $organizationId !== '' ? (int) $organizationId : null,
            'event_type' => Str::limit($eventType, 120, ''),
            'entity_type' => $entityType ?? ($subject !== null ? $subject->getTable() : 'system'),
            'entity_id' => $entityId ?? $subject?->getKey(),
            'user_id' => $userId ?? Auth::id(),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            'metadata' => json_encode(self::scrub($metadata), JSON_UNESCAPED_UNICODE),
            'correlation_id' => $correlation !== null && $correlation !== '' ? Str::limit($correlation, 100, '') : null,
            'occurred_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function scrub(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (self::isDenied($key)) {
                $clean[$key] = '[redacted]';

                continue;
            }
            if (is_array($value)) {
                $clean[$key] = self::scrub($value);

                continue;
            }
            $clean[$key] = is_string($value) ? Str::limit($value, 200, '') : $value;
        }

        return $clean;
    }

    private static function isDenied(string|int $key): bool
    {
        $key = strtolower((string) $key);
        // Structural keys that merely contain a denied fragment but carry no content.
        if (in_array($key, ['changed_fields', 'count', 'ids', 'status', 'reason_code'], true)) {
            return false;
        }
        foreach (self::DENIED_FRAGMENTS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
