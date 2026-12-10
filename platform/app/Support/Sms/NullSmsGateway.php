<?php

namespace App\Support\Sms;

/** Default gateway: refuses to send. A missing provider must never silently "succeed". */
class NullSmsGateway implements SmsGateway
{
    public function send(string $to, string $text): void
    {
        throw new SmsNotConfiguredException;
    }
}
