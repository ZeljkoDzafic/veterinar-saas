<?php

declare(strict_types=1);

namespace App\Support\Legal;

/**
 * Spisak podobrađivača i primalaca generisan iz STVARNO uključenih servisa u konfiguraciji.
 *
 * Nijedna stavka nije ručno upisana osim hostinga (nije vidljiv iz konfiguracije aplikacije). Kanal ili provajder
 * koji je isključen ili nema ključeve ("fail-closed", kao i u kodu koji šalje) se ne prikazuje.
 * Lokacije obrade su pretpostavke iz opšteg znanja i nose oznaku [PROVJERA] u lang/legal.php (docs/LEGAL.md).
 */
final class Subprocessors
{
    /** @var array<string, string> ključ provajdera iz config/mail_rotation.php => ključ u lang/legal.php (sub.*) */
    private const MAIL = [
        'brevo' => 'brevo', 'resend' => 'resend', 'mailjet' => 'mailjet', 'sendpulse' => 'sendpulse', 'mailtrap' => 'mailtrap',
    ];

    /** @return list<array{key: string, type: string}> type: processor | authority */
    public static function active(): array
    {
        $rows = [];
        foreach ((array) config('legal.hosting', []) as $host) {
            $rows[] = ['key' => (string) $host, 'type' => 'processor'];
        }

        foreach (self::mailProviders() as $key) {
            $rows[] = ['key' => $key, 'type' => 'processor'];
        }

        foreach (['telegram', 'viber', 'whatsapp'] as $channel) {
            if (self::channelUsable($channel)) {
                $rows[] = ['key' => $channel, 'type' => 'processor'];
            }
        }

        if (config('services.sms.driver') === 'infobip' && filled(config('services.sms.infobip.api_key'))) {
            $rows[] = ['key' => 'infobip', 'type' => 'processor'];
        }

        if ((bool) config('push.enabled') && filled(config('push.fcm.project_id')) && filled(config('push.fcm.private_key'))) {
            $rows[] = ['key' => 'fcm', 'type' => 'processor'];
        }

        if ((bool) config('ai.note_draft.enabled') && filled(config('services.anthropic.key'))) {
            $rows[] = ['key' => 'anthropic', 'type' => 'processor'];
        }

        if ((bool) config('deposits.enabled') && config('deposits.gateway', 'null') !== 'null') {
            $rows[] = ['key' => 'payments', 'type' => 'processor'];
        }

        foreach ((array) config('fiscalization.jurisdictions', []) as $code => $j) {
            if (($j['enabled'] ?? false) === true) {
                $rows[] = ['key' => 'fiscal_'.$code, 'type' => 'authority'];
            }
        }

        return $rows;
    }

    /** @return list<string> */
    private static function mailProviders(): array
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array', 'null'], true)) {
            return [];
        }

        if ($mailer === 'rotating') {
            $keys = [];
            foreach ((array) config('mail_rotation.providers', []) as $name => $p) {
                $usable = (bool) ($p['enabled'] ?? false) && filled($p['host'] ?? null) && filled($p['username'] ?? null)
                    && filled($p['password'] ?? null) && filled($p['from_address'] ?? null);
                // 'testing' je sandbox: ne prima stvarne podatke i ne navodi se.
                if ($usable && isset(self::MAIL[$name])) {
                    $keys[] = self::MAIL[$name];
                }
            }

            return $keys;
        }

        // Jedan SMTP provajder: prepoznaj po hostu, inače generička stavka.
        $host = strtolower((string) config('mail.mailers.smtp.host'));
        foreach (self::MAIL as $name => $key) {
            $known = strtolower((string) config("mail_rotation.providers.{$name}.host"));
            if ($known !== '' && $host === $known) {
                return [$key];
            }
        }

        return $host === '' ? [] : ['smtp_other'];
    }

    private static function channelUsable(string $channel): bool
    {
        $c = (array) config("messaging.channels.{$channel}", []);
        if (! (bool) ($c['enabled'] ?? false)) {
            return false;
        }

        return match ($channel) {
            'telegram' => filled($c['bot_token'] ?? null),
            'viber' => filled($c['auth_token'] ?? null),
            'whatsapp' => filled($c['access_token'] ?? null) && filled($c['phone_number_id'] ?? null),
            default => false,
        };
    }
}
