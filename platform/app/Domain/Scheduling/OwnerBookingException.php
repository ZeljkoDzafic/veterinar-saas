<?php

namespace App\Domain\Scheduling;

use RuntimeException;

/** Greška zakazivanja kroz portal; `status` je HTTP status, poruka je već lokalizovana. */
final class OwnerBookingException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
