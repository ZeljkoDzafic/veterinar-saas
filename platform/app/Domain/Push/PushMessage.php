<?php

declare(strict_types=1);

namespace App\Domain\Push;

/**
 * Neutralna push poruka. Naslov i tekst su genericki (zakljucan ekran); `type` je jedina oznaka
 * vrste obavijesti u data payloadu. Nikad ime, usluga, ordinacija, vrijeme ni klinicki detalj.
 */
final readonly class PushMessage
{
    public function __construct(
        public string $title,
        public string $body,
        public string $type = 'appointment',
    ) {}
}
