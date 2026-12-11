<?php

declare(strict_types=1);

namespace App\Domain\Push;

use RuntimeException;

final class PushDeliveryException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $tokenInvalid = false)
    {
        parent::__construct($message);
    }

    public static function invalidToken(): self
    {
        return new self('Push token vise ne vazi.', true);
    }

    public static function rejected(int $status): self
    {
        return new self('Push provajder je odbio poruku (HTTP '.$status.').');
    }

    public static function notConfigured(): self
    {
        return new self('Push nije konfigurisan.');
    }
}
