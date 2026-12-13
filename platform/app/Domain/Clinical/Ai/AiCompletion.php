<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

/** Tokeni su opcioni: provajder ih vraća ili ne; brojač tada procjenjuje iz dužine teksta. */
final readonly class AiCompletion
{
    public function __construct(public string $text, public string $provider, public string $model, public ?int $inputTokens = null, public ?int $outputTokens = null) {}
}
