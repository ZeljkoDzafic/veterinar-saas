<?php

namespace App\Console\Commands;

use App\Domain\Documents\RetentionPolicyService;
use App\Models\Document;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use Illuminate\Console\Command;

/**
 * Povezuje RetentionPolicyService sa operativnim tokom: nalazi dokumente koji su označeni za
 * uklanjanje i kojima je `retain_until` prošao.
 *
 * DRY-RUN JE ZADAN. Bez `--apply` komanda samo broji. Sa `--apply` jedino što radi je da u
 * `metadata.retention.eligible_flagged_at` upiše vrijeme i zapiše audit događaj. NIKAD ne poziva
 * DELETE, ne briše objekat iz storage-a i ne mijenja klinički zapis. Ne označava dokumente za
 * brisanje: bez retention rasporeda koji potvrdi vlasnik/DPO to ne smije biti automatski.
 * Izlaz nosi samo brojeve.
 */
class ReviewDocumentRetention extends Command
{
    protected $signature = 'documents:retention-review {--apply : Upiši oznaku i audit (zadano samo dry-run)}';

    protected $description = 'Dry-run (zadano) pregled dokumenata kojima je istekao retain_until; --apply ih samo označi, nikad ne briše';

    public function handle(RetentionPolicyService $retention, OrganizationRunner $runner, PrivacyAudit $audit): int
    {
        $apply = (bool) $this->option('apply');
        $eligible = 0;
        $flagged = 0;

        foreach ($runner->organizationIds() as $organizationId) {
            $runner->run($organizationId, function () use ($retention, $audit, $organizationId, $apply, &$eligible, &$flagged): void {
                $documents = Document::query()->withoutGlobalScope(TenantScope::class)
                    ->where('organization_id', $organizationId)
                    ->whereRaw("metadata->'retention'->>'status' = ?", ['marked_for_deletion'])
                    ->lazyById(200);

                foreach ($documents as $document) {
                    if (! $retention->isEligibleForPhysicalRemoval($document)) {
                        continue;
                    }

                    $eligible++;

                    if ($apply && $retention->flagEligible($document)) {
                        $flagged++;
                        $audit->record($organizationId, 'document.retention.eligible_flagged', $document, ['reason' => 'retain_until_passed']);
                    }
                }
            });
        }

        $this->info(sprintf('%s: spremno za uklanjanje %d, zabilježeno %d (ništa se ne briše).', $apply ? 'Primijenjeno' : 'Dry-run', $eligible, $flagged));

        return self::SUCCESS;
    }
}
