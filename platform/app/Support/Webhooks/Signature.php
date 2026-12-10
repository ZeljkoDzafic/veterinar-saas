<?php

namespace App\Support\Webhooks;

/** Constant-time HMAC verification for webhook payloads (A-08). */
final class Signature
{
    /**
     * @param  string  $prefix  e.g. 'sha256=' for Meta's X-Hub-Signature-256
     */
    public static function hmacSha256Matches(string $rawBody, ?string $header, ?string $secret, string $prefix = ''): bool
    {
        if ($secret === null || $secret === '' || $header === null || $header === '') {
            return false;
        }

        return hash_equals($prefix.hash_hmac('sha256', $rawBody, $secret), $header);
    }
}
