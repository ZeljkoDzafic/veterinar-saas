<?php

namespace App\Domain\Inventory\Exceptions;

use DomainException;

/** Pravilo prenosa zalihe između organizacija je prekršeno; poruka je prevedena i spremna za prikaz. */
class StockTransferException extends DomainException
{
    public static function of(string $reason, array $params = []): self
    {
        return new self((string) __('inventory.interorg.errors.'.$reason, $params));
    }
}
