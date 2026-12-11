<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

/**
 * Jedina granica prema vanjskom AI provajderu za kliničke nacrte (ADR-0017). Implementacija smije
 * poslati SAMO `system` i `user` tekst koji joj preda NoteDraftService (već očišćen od identifikatora)
 * i ne smije logovati sadržaj. Provajder se bira konfiguracijom; bez ključa je isključeno (NullAiGateway).
 */
interface AiGateway
{
    public function enabled(): bool;

    /**
     * @throws AiDisabledException kad provajder nije uključen
     * @throws AiGatewayException kad provajder ne odgovori ispravno (bez sadržaja u poruci)
     */
    public function complete(string $system, string $user, int $maxTokens): AiCompletion;
}
