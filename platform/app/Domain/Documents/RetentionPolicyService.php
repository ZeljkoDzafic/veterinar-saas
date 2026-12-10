<?php

namespace App\Domain\Documents;

use App\Models\Document;
use Carbon\CarbonImmutable;

/**
 * Retention stanje dokumenta (port iz dental-saas). Tabela `documents` nema kolonu za retention,
 * pa se stanje čuva u `metadata.retention`. Ova klasa NIKAD ne poziva Document::delete() ni bilo
 * koji DELETE upit: fizičko uklanjanje (ako je ikad zakonski dozvoljeno) je poseban, ručno
 * odobren ops proces van ovog servisa. Klinički zapis se ne briše; ispravke se verzionišu.
 */
class RetentionPolicyService
{
    public function markForDeletion(Document $document, string $reason, ?CarbonImmutable $retainUntil = null): Document
    {
        $metadata = $document->metadata ?? [];
        $metadata['retention'] = [
            'status' => 'marked_for_deletion',
            'reason' => $reason,
            'marked_at' => CarbonImmutable::now()->toIso8601String(),
            'retain_until' => $retainUntil?->toIso8601String(),
        ];

        $document->metadata = $metadata;
        $document->save();

        return $document;
    }

    public function restore(Document $document): Document
    {
        $metadata = $document->metadata ?? [];
        unset($metadata['retention']);

        $document->metadata = $metadata;
        $document->save();

        return $document;
    }

    /**
     * Fail-safe po dizajnu: bez eksplicitnog retain_until dokument se NIKAD ne smatra spremnim za
     * fizičko uklanjanje; odsustvo podatka ne implicira dozvolu za brisanje.
     */
    public function isEligibleForPhysicalRemoval(Document $document): bool
    {
        $retention = ($document->metadata ?? [])['retention'] ?? null;

        if (! is_array($retention) || ($retention['status'] ?? null) !== 'marked_for_deletion') {
            return false;
        }

        $retainUntil = $retention['retain_until'] ?? null;

        return is_string($retainUntil) && CarbonImmutable::parse($retainUntil)->isPast();
    }

    /**
     * Bilježi da je dokument ostao označen i da mu je retain_until prošao. NE briše i NE mijenja
     * `status`; ostavlja vidljiv trag za ops proces. Idempotentno.
     */
    public function flagEligible(Document $document): bool
    {
        if (! $this->isEligibleForPhysicalRemoval($document)) {
            return false;
        }

        $metadata = $document->metadata ?? [];
        $retention = $metadata['retention'] ?? null;

        if (! is_array($retention) || isset($retention['eligible_flagged_at'])) {
            return false;
        }

        $retention['eligible_flagged_at'] = CarbonImmutable::now()->toIso8601String();
        $metadata['retention'] = $retention;
        $document->metadata = $metadata;
        $document->save();

        return true;
    }
}
