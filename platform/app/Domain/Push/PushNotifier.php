<?php

namespace App\Domain\Push;

use App\Models\Owner;

/**
 * Sends a NEUTRAL notification to all of an owner's registered devices, behind `push.enabled`.
 * The text is generic (lock screen) and localized; invalid tokens are revoked.
 */
final class PushNotifier
{
    public function __construct(private readonly PushGateway $gateway, private readonly DeviceTokenService $tokens) {}

    public static function enabled(): bool
    {
        return config('push.enabled') === true;
    }

    public function canReach(Owner $owner): bool
    {
        return self::enabled() && $this->gateway->isConfigured() && $this->tokens->hasActive($owner);
    }

    /** @return int devices that accepted the message; throws when none did, so a cascade can fall through */
    public function notifyOwner(Owner $owner, string $type = 'appointment'): int
    {
        if (! self::enabled() || ! $this->gateway->isConfigured()) {
            return 0;
        }
        $locale = $owner->preferred_language ?: (string) config('app.locale');
        $message = new PushMessage((string) config('app.name'), (string) __('push.appointment_notice', [], $locale), $type);

        $delivered = 0;
        foreach ($this->tokens->activeTokens($owner) as $device) {
            try {
                $this->gateway->send($device['token'], $device['platform'], $message);
                $delivered++;
            } catch (PushDeliveryException $e) {
                if ($e->tokenInvalid) {
                    $this->tokens->revokeById($device['id']);
                }
            }
        }

        return $delivered;
    }
}
