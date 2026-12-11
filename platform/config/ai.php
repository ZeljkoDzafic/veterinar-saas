<?php

declare(strict_types=1);

/**
 * AI nacrt kliničke bilješke iz diktata (ADR-0017). ISKLJUČENO po defaultu i bez ključa.
 * Uključenje je odluka vlasnika proizvoda UZ potpisan DPA/zero-retention sa provajderom, procjenu
 * regije, unos u DPIA i klinički pregled prompta (.specify/specs/006-tender-ai-portal-booking/tasks.md,
 * odluke O-1..O-5). Nema treninga na zdravstvenim podacima (Ustav §7). Ključ: ANTHROPIC_API_KEY.
 */
return [
    'note_draft' => [
        'enabled' => (bool) env('AI_NOTE_DRAFT_ENABLED', false),
        'max_input_chars' => (int) env('AI_NOTE_DRAFT_MAX_INPUT_CHARS', 4000),
        'max_output_tokens' => (int) env('AI_NOTE_DRAFT_MAX_OUTPUT_TOKENS', 800),
        'model' => env('AI_NOTE_DRAFT_MODEL', 'claude-sonnet-5-5'),
    ],
];
