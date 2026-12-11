<?php

namespace App\Domain\Push;

use App\Models\Owner;
use App\Models\OwnerDevice;

/**
 * Sends a NEUTRAL notification to all of an owner's registered devices (`owner_devices`), behind
 * `push.enabled`. The text is generic (lock screen) and localized; a token the provider reports as
 * invalid is removed. Runs under the caller's RLS context (practice or owner).
 */
final class PushNotifier
{
    public function __construct(private readonly PushSender $sender) {}

    public static function enabled(): bool
    {
        return config('push.enabled') === true;
    }

    public function canReach(Owner $owner): bool
    {
        return self::enabled() && ! $this->sender instanceof NullPushSender
            && OwnerDevice::query()->where('owner_id', $owner->id)->exists();
    }

    /** @return int devices that accepted the message */
    public function notifyOwner(Owner $owner, string $type = 'appointment'): int
    {
        if (! $this->canReach($owner)) {
            return 0;
        }
        $locale = $owner->preferred_language ?: (string) config('app.locale');
        $title = (string) config('app.name');
        $body = (string) __('push.appointment_notice', [], $locale);

        $delivered = 0;
        foreach (OwnerDevice::query()->where('owner_id', $owner->id)->get() as $device) {
            try {
                $this->sender->send($device->token, $device->platform, $title, $body, ['type' => $type]);
                $delivered++;
            } catch (PushDeliveryException $e) {
                if ($e->tokenInvalid) {
                    $device->delete();
                }
            }
        }

        return $delivered;
    }
}
