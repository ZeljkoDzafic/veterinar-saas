<?php

namespace Tests\Support;

use App\Domain\Clinical\Ai\AiCompletion;
use App\Domain\Clinical\Ai\AiGateway;

/** Lažni provajder za testove: nema mreže ni ključa; pamti šta mu je poslato. */
final class FakeAiGateway implements AiGateway
{
    public int $calls = 0;

    public string $lastSystem = '';

    public string $lastUser = '';

    public function __construct(public string $reply = 'Uredna bilješka.') {}

    public function enabled(): bool
    {
        return true;
    }

    public function complete(string $system, string $user, int $maxTokens): AiCompletion
    {
        $this->calls++;
        $this->lastSystem = $system;
        $this->lastUser = $user;

        return new AiCompletion($this->reply, 'fake', 'fake-model');
    }
}
