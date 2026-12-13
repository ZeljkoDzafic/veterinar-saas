<?php

declare(strict_types=1);

/**
 * AI nacrt kliničke bilješke iz diktata (ADR-0017). ISKLJUČENO po defaultu i bez ključa.
 * Uključenje je odluka vlasnika proizvoda UZ potpisan DPA/zero-retention sa provajderom, procjenu
 * regije, unos u DPIA i klinički pregled prompta (.specify/specs/006-tender-ai-portal-booking/tasks.md,
 * odluke O-1..O-5). Po ambulanti je dodatno isključeno dok ga ambulanta izričito ne uključi
 * (`organizations.settings.ai.note_draft`) i dok ga plan dozvoljava (entitlement `ai_note_draft`, D-01). Nema treninga na zdravstvenim podacima (Ustav §7). Ključ: ANTHROPIC_API_KEY.
 */
return [
    'note_draft' => [
        'enabled' => (bool) env('AI_NOTE_DRAFT_ENABLED', false),
        'max_input_chars' => (int) env('AI_NOTE_DRAFT_MAX_INPUT_CHARS', 4000),
        'max_output_tokens' => (int) env('AI_NOTE_DRAFT_MAX_OUTPUT_TOKENS', 800),
        'model' => env('AI_NOTE_DRAFT_MODEL', 'claude-sonnet-5-5'),
        // E-04: ograničenja PO AMBULANTI (0 = bez ograničenja tog tipa). Brojači su u `ai_usage_daily` (bez teksta).
        'daily_limit_per_practice' => (int) env('AI_NOTE_DRAFT_DAILY_LIMIT', 100),
        'rate_limit_per_user_per_minute' => (int) env('AI_NOTE_DRAFT_USER_PER_MINUTE', 6),
        'rate_limit_per_practice_per_minute' => (int) env('AI_NOTE_DRAFT_PRACTICE_PER_MINUTE', 20),
        // Cijena po milion tokena (ulaz + izlaz) u valuti ugovora s provajderom; NULL = novac se ne računa (odluka O-4).
        'cost_per_million_tokens' => is_numeric(env('AI_NOTE_DRAFT_COST_PER_MILLION_TOKENS')) ? (float) env('AI_NOTE_DRAFT_COST_PER_MILLION_TOKENS') : null,
    ],
];
