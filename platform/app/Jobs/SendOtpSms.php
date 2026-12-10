<?php

namespace App\Jobs;

use App\Support\Sms\SmsGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Delivers a portal login code. The payload is encrypted at rest in the queue (ShouldBeEncrypted),
 * the code and phone number are never logged, and without a configured provider the job FAILS
 * (fail-closed) instead of pretending the code was sent.
 */
class SendOtpSms implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(public string $phone, public string $code) {}

    public function handle(SmsGateway $gateway): void
    {
        $gateway->send($this->phone, "Moj Veterinar: vaš kod za prijavu je {$this->code}. Važi 10 minuta. Nikome ga ne dajte.");
    }

    public function failed(\Throwable $e): void
    {
        // Class name only: provider messages may echo the request body (which contains the code).
        Log::warning('Portal OTP SMS was not delivered', ['reason' => $e::class]);
    }
}
