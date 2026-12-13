<?php

declare(strict_types=1);

namespace App\Domain\Pets\Registry;

/**
 * Rezultat pretrage/verifikacije u registru. `status`: found | not_found | unavailable. Nema podataka vlasnika:
 * samo da li registar poznaje čip i (opciono) njegovu vlastitu referencu.
 */
final readonly class RegistryLookupResult
{
    public const string FOUND = 'found';

    public const string NOT_FOUND = 'not_found';

    public const string UNAVAILABLE = 'unavailable';

    private function __construct(public string $status, public string $gateway, public ?string $registryReference = null) {}

    public static function found(string $gateway, ?string $registryReference = null): self
    {
        return new self(self::FOUND, $gateway, $registryReference);
    }

    public static function notFound(string $gateway): self
    {
        return new self(self::NOT_FOUND, $gateway);
    }

    public static function unavailable(string $gateway): self
    {
        return new self(self::UNAVAILABLE, $gateway);
    }

    public function isFound(): bool
    {
        return $this->status === self::FOUND;
    }

    public function isAvailable(): bool
    {
        return $this->status !== self::UNAVAILABLE;
    }
}
