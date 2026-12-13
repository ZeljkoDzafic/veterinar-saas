<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

use RuntimeException;

/** Registar nije podešen ili nije dostupan (fail-closed). Poruka nikad ne nosi broj čipa. */
final class RegistryUnavailableException extends RuntimeException
{
    public function __construct(public readonly string $gateway)
    {
        parent::__construct('Registar životinja nije podešen ili nije dostupan ('.$gateway.').');
    }
}
