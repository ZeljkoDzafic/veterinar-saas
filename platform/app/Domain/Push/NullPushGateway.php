<?php

declare(strict_types=1);

namespace App\Domain\Push;

/**
 * Podrazumijevani gateway: nikad ne salje. Aktivan kad je `PUSH_ENABLED` isključen ili nema
 * kredencijala FCM-a.
 */
final class NullPushGateway implements PushGateway
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(string $token, string $platform, PushMessage $message): void
    {
        throw PushDeliveryException::notConfigured();
    }
}
