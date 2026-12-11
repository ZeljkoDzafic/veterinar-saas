<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

/** Podrazumijevano: AI isključen (flag ili ključ nedostaje). Nikad ne pravi mrežni poziv. */
final class NullAiGateway implements AiGateway
{
    public function enabled(): bool
    {
        return false;
    }

    public function complete(string $system, string $user, int $maxTokens): AiCompletion
    {
        throw new AiDisabledException('AI nacrt bilješke nije uključen.');
    }
}
