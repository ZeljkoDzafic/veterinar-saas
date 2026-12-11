<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

final readonly class AiCompletion
{
    public function __construct(public string $text, public string $provider, public string $model) {}
}
