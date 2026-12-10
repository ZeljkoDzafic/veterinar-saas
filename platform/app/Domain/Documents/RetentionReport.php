<?php

namespace App\Domain\Documents;

use App\Models\Document;
use App\Models\Organization;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\TenantScope;

/**
 * Izvještaj o retention stanju dokumenata po ambulanti (pregled za administratora). Samo brojevi
 * i naziv ambulante: nikad nazivi fajlova ni identiteti vlasnika/životinja. Čita (nikad ne
 * mijenja, ne briše), po ambulanti u vlastitom kontekstu jer `documents` ima RLS.
 *
 * @phpstan-type Row array{organization_id: int, organization: string, marked: int, eligible: int, flagged: int, next_retain_until: ?string}
 */
class RetentionReport
{
    public function __construct(
        private readonly RetentionPolicyService $retention,
        private readonly OrganizationRunner $runner,
    ) {}

    /** @return list<Row> */
    public function rows(): array
    {
        $rows = [];

        foreach ($this->runner->organizationIds() as $organizationId) {
            $rows[] = $this->runner->run($organizationId, function () use ($organizationId): array {
                $marked = $eligible = $flagged = 0;
                $next = null;

                $documents = Document::query()->withoutGlobalScope(TenantScope::class)
                    ->where('organization_id', $organizationId)
                    ->whereRaw("metadata->'retention'->>'status' = ?", ['marked_for_deletion'])
                    ->lazyById(200);

                foreach ($documents as $document) {
                    $marked++;

                    if ($this->retention->isEligibleForPhysicalRemoval($document)) {
                        $eligible++;
                    }

                    $retention = ($document->metadata ?? [])['retention'] ?? [];

                    if (is_array($retention) && isset($retention['eligible_flagged_at'])) {
                        $flagged++;
                    }

                    $until = is_array($retention) && is_string($retention['retain_until'] ?? null) ? $retention['retain_until'] : null;

                    if ($until !== null && ($next === null || $until < $next)) {
                        $next = $until;
                    }
                }

                return [
                    'organization_id' => $organizationId,
                    'organization' => (string) Organization::withoutGlobalScopes()->whereKey($organizationId)->value('name'),
                    'marked' => $marked,
                    'eligible' => $eligible,
                    'flagged' => $flagged,
                    'next_retain_until' => $next,
                ];
            });
        }

        return $rows;
    }
}
