<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

use RuntimeException;

/** Prekoračen minutni ili dnevni limit AI nacrta (E-04). Poruka nikad ne nosi sadržaj. */
final class AiRateLimitedException extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly ?int $retryAfterSeconds = null)
    {
        parent::__construct((string) __('ai.draft.rate_limited_'.$reason));
    }
}
