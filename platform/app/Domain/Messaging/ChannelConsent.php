<?php

namespace App\Domain\Messaging;

use App\Models\Owner;

/**
 * Per-channel consent in owners.preferences.consent_channels (existing pattern, see
 * AppointmentReminderService / WaitlistService). true = agreed, false = withdrawn, absent = never asked.
 * Linking a chat sets true; STOP / provider block sets false. A sibling `consent_channels_meta` keeps
 * when and from where (no personal data).
 */
final class ChannelConsent
{
    public const CHAT = ['telegram', 'viber', 'whatsapp'];

    public static function get(Owner $owner, string $channel): ?bool
    {
        $value = (((array) $owner->preferences)['consent_channels'] ?? [])[$channel] ?? null;

        return is_bool($value) ? $value : null;
    }

    /** Whether the owner's consent permits this channel for this purpose. */
    public static function allows(Owner $owner, string $channel, Purpose $purpose): bool
    {
        $consent = self::get($owner, $channel);

        // A login code is a transactional message the owner asked for: only an explicit withdrawal blocks it.
        if ($purpose === Purpose::Otp) {
            return $consent !== false;
        }

        // Reminders: e-mail is a service message (allowed unless refused); everything else needs an explicit opt-in.
        return $channel === 'mail' ? $consent !== false : $consent === true;
    }

    public static function set(Owner $owner, string $channel, bool $granted, string $source): void
    {
        $prefs = (array) $owner->preferences;
        $prefs['consent_channels'] = array_merge((array) ($prefs['consent_channels'] ?? []), [$channel => $granted]);
        $prefs['consent_channels_meta'] = array_merge((array) ($prefs['consent_channels_meta'] ?? []), [
            $channel => ['granted' => $granted, 'at' => now()->toIso8601String(), 'source' => $source],
        ]);
        $owner->forceFill(['preferences' => $prefs])->save();
    }
}
