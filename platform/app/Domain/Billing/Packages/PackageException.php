<?php

declare(strict_types=1);

namespace App\Domain\Billing\Packages;

use RuntimeException;

/** Nedozvoljena radnja nad paketom. `reason` je stabilan kôd, poruka je lokalizovana i bez internih ID-eva. */
final class PackageException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct((string) __('packages.errors.'.$reason));
    }
}
