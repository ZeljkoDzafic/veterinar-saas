<?php

namespace App\Support\Sms;

interface SmsGateway
{
    /** @throws SmsNotConfiguredException when no provider is configured (fail-closed) */
    public function send(string $to, string $text): void;
}
