<?php

declare(strict_types=1);

namespace App\Support\Legal;

/** Registar javnih pravnih stranica: ključ stranice => putanja (isti URL-ovi u svim proizvodima). */
final class LegalPages
{
    /** @var array<string, string> */
    public const PATHS = [
        'terms' => 'uslovi-koristenja',
        'privacy' => 'politika-privatnosti',
        'cookies' => 'politika-kolacica',
        'dpa' => 'obrada-podataka',
        'imprint' => 'pravne-informacije',
        'request' => 'zahtjev-podataka',
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::PATHS);
    }

    public static function url(string $key): string
    {
        return url('/'.self::PATHS[$key]);
    }

    /**
     * Parametri koje svaki tekst u lang/legal.php smije koristiti.
     *
     * @return array<string, string|int>
     */
    public static function params(): array
    {
        return [
            'pending' => (string) config('legal.pending_tag'),
            'verify' => (string) config('legal.verify_tag'),
            'company' => (string) (config('legal.company.name') ?: '[POPUNITI]'),
            'email' => (string) (config('legal.privacy_email') ?: '[POPUNITI]'),
            'version' => (string) config('legal.version'),
            'days' => (int) config('legal.request_response_days'),
            'grace' => (int) config('privacy.deletion_grace_days'),
            'link_hours' => (int) config('privacy.request_link_ttl_hours'),
            'row_days' => (int) config('privacy.request_row_retention_days'),
            'lost_days' => (int) config('portal.lost_pets.public_days'),
            'cancel_hours' => (int) config('portal.appointments.cancel_min_hours'),
            'idle' => (int) config('portal.web.idle_minutes'),
            'link_minutes' => (int) config('messaging.link_token_ttl_minutes'),
        ];
    }
}
