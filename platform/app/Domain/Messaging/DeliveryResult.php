<?php

namespace App\Domain\Messaging;

use App\Models\Owner;

/** Outcome of a cascade run. `attempts` holds channel keys only (never addresses or text). */
final readonly class DeliveryResult
{
    /** @param list<array{channel: string, ok: bool, error: ?string}> $attempts */
    public function __construct(
        public ?string $channel,
        public ?Owner $owner,
        public array $attempts,
    ) {}

    public function delivered(): bool
    {
        return $this->channel !== null;
    }

    /** No channel was even tried: nothing was available or reachable. */
    public function noChannel(): bool
    {
        return $this->attempts === [];
    }

    /** Something was tried and everything failed (transient problem: a retry makes sense). */
    public function allFailed(): bool
    {
        return ! $this->delivered() && $this->attempts !== [];
    }
}
