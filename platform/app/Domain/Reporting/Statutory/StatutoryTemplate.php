<?php

namespace App\Domain\Reporting\Statutory;

final readonly class StatutoryTemplate
{
    public const STATUS_INTERNAL = 'internal';

    public const STATUS_UNCONFIRMED = 'unconfirmed';

    public const STATUS_CONFIRMED = 'confirmed';

    /** @param list<string> $columns */
    public function __construct(
        public string $key,
        public string $titleKey,
        public ?string $jurisdiction,
        public string $status,
        public string $kind,
        public ?string $sourceDocument,
        public array $columns,
    ) {}

    /** Sve što nije potvrđeno zvaničnom specifikacijom nosi oznaku NEPOTVRĐENO u izvozu. */
    public function isOfficial(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }
}
