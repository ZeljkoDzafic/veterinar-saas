<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

use Carbon\CarbonImmutable;

/**
 * NACRT bilješke iz diktata. Nije klinički zapis: nema ID-a u kartonu i ne upisuje se nigdje dok
 * veterinar ne pregleda, izmijeni i potvrdi (NoteDraftService::accept). `status` je uvijek 'draft'.
 */
final readonly class NoteDraft
{
    public const string STATUS = 'draft';

    public function __construct(
        public string $text,
        public string $provider,
        public string $model,
        public string $promptVersion,
        public CarbonImmutable $generatedAt,
        public int $redactions,
    ) {}

    public function status(): string
    {
        return self::STATUS;
    }
}
