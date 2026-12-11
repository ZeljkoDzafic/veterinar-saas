<?php

declare(strict_types=1);

namespace App\Domain\Push;

/**
 * Slanje jedne push poruke na jedan token uredjaja. Isti adapter obrazac kao MessagingChannel i
 * AiGateway: pozivalac zavisi samo od interfejsa, provajder (FCM) je zamjenjiv.
 *
 * Ugovor: implementacija ne smije logovati ni persistovati token ni tekst poruke, a bez
 * kredencijala (`isConfigured()` false) ne smije napraviti mrezni poziv.
 */
interface PushGateway
{
    public function isConfigured(): bool;

    /**
     * @throws PushDeliveryException provajder je odbio poruku; `tokenInvalid` kad token vise ne vazi
     */
    public function send(string $token, string $platform, PushMessage $message): void;
}
