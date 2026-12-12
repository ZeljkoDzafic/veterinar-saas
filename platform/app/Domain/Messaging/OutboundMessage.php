<?php

namespace App\Domain\Messaging;

/**
 * A neutral message for one owner. `text` is the localised plain text (chat, SMS, e-mail body);
 * `variables` feed provider templates that cannot carry free text (WhatsApp): otp = [code],
 * reminder = [animal, practice, when]. Never logged, never audited.
 */
final readonly class OutboundMessage
{
    /** @param list<string> $variables */
    public function __construct(
        public Purpose $purpose,
        public string $text,
        public string $subject,
        public string $locale,
        public array $variables = [],
    ) {}
}
