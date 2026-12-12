<?php

namespace App\Jobs;

use App\Domain\Messaging\ChannelFailed;
use App\Domain\Messaging\OtpDeliveryChain;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Delivers a portal login code over the channel cascade (spec 008). The payload is encrypted at rest in
 * the queue (ShouldBeEncrypted); the code and phone number are never logged. Without any available channel
 * the job ends quietly (audited as undeliverable, no retry: nothing would change); when channels were tried
 * and all failed it throws so the queue retries (fail-closed: a code is never reported as sent).
 */
class DeliverPortalOtp implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @param list<int> $ownerIds owner rows (one person, possibly several practices) the code was issued for */
    public function __construct(public string $phone, public string $code, public array $ownerIds = []) {}

    public function handle(OtpDeliveryChain $chain): void
    {
        $result = $chain->deliver($this->ownerIds, $this->code);

        if ($result->allFailed()) {
            throw new ChannelFailed('portal otp: every available channel failed');
        }
    }

    public function failed(\Throwable $e): void
    {
        // Class name only: provider messages may echo the request body (which contains the code).
        Log::warning('Portal OTP was not delivered', ['reason' => $e::class]);
    }
}
