<?php

declare(strict_types=1);

namespace App\Domain\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * FCM HTTP v1 (`projects/{id}/messages:send`) sa OAuth2 pristupnim tokenom servisnog naloga
 * (JWT RS256, scope `firebase.messaging`). Bez projekta, e-pošte i ključa servisnog naloga
 * `isConfigured()` je false i nema mrežnog poziva. Treća strana: Firebase projekat i DPA (vidi
 * config/push.php).
 *
 * Ne loguje token ni tekst; greške se prevode u PushDeliveryException bez tijela odgovora.
 */
final class FcmPushSender implements PushSender
{
    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function __construct(
        private readonly string $projectId,
        private readonly string $clientEmail,
        private readonly string $privateKey,
        private readonly int $timeoutSeconds = 10,
    ) {}

    public function isConfigured(): bool
    {
        return $this->projectId !== '' && $this->clientEmail !== '' && $this->privateKey !== '';
    }

    public function send(string $token, string $platform, string $title, string $body, array $data = []): void
    {
        if (! $this->isConfigured()) {
            throw PushDeliveryException::notConfigured();
        }

        $payload = [
            'message' => [
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                'data' => array_map('strval', array_filter($data, fn ($v) => $v !== null)),
                'android' => [
                    'priority' => 'HIGH',
                    // PRIVATE: na zakljucanom ekranu se prikazuje samo neutralan tekst.
                    'notification' => ['channel_id' => 'appointments', 'visibility' => 'PRIVATE'],
                ],
                'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
            ],
        ];

        $response = Http::timeout($this->timeoutSeconds)
            ->withToken($this->accessToken())
            ->acceptJson()
            ->post('https://fcm.googleapis.com/v1/projects/'.rawurlencode($this->projectId).'/messages:send', $payload);

        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $errorStatus = $response->json('error.status');

        if ($status === 404 || $errorStatus === 'UNREGISTERED' || $errorStatus === 'INVALID_ARGUMENT') {
            throw PushDeliveryException::invalidToken();
        }

        throw PushDeliveryException::rejected($status);
    }

    private function accessToken(): string
    {
        $cacheKey = 'push:fcm:access_token:'.hash('sha256', $this->clientEmail);
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url((string) json_encode([
            'iss' => $this->clientEmail,
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $unsigned = $header.'.'.$claims;
        $signature = '';

        try {
            $ok = openssl_sign($unsigned, $signature, str_replace('\n', "\n", $this->privateKey), OPENSSL_ALGO_SHA256);
        } catch (Throwable) {
            $ok = false;
        }

        if (! $ok || ! is_string($signature)) {
            throw PushDeliveryException::notConfigured();
        }

        $response = Http::timeout($this->timeoutSeconds)->asForm()->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $unsigned.'.'.$this->base64Url($signature),
        ]);

        $access = $response->json('access_token');

        if (! $response->successful() || ! is_string($access) || $access === '') {
            throw PushDeliveryException::rejected($response->status());
        }

        Cache::put($cacheKey, $access, 3000);

        return $access;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
