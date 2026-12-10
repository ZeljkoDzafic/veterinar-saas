<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Http;

/**
 * Infobip SMS (JSON API). NEPOTVRDJENO: endpoint shape follows Infobip's public "sms/2/text/advanced"
 * documentation as remembered by the author; verify against the contract/sandbox before use.
 */
class InfobipSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $sender,
    ) {}

    public function send(string $to, string $text): void
    {
        Http::withHeaders(['Authorization' => 'App '.$this->apiKey])
            ->acceptJson()
            ->timeout(10)
            ->post(rtrim($this->baseUrl, '/').'/sms/2/text/advanced', [
                'messages' => [[
                    'from' => $this->sender,
                    'destinations' => [['to' => $to]],
                    'text' => $text,
                ]],
            ])
            ->throw();
    }
}
