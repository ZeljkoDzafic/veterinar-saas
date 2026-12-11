<?php

namespace App\Console\Commands;

use App\Domain\Scheduling\WaitlistService;
use App\Support\Privacy\OrganizationRunner;
use Illuminate\Console\Command;

class ProcessWaitlist extends Command
{
    protected $signature = 'waitlist:process';

    protected $description = 'Ističu neodgovorene ponude liste čekanja i slobodan termin prosljeđuje sljedećem.';

    public function handle(WaitlistService $service, OrganizationRunner $runner): int
    {
        $expired = 0;
        foreach ($runner->organizationIds() as $organizationId) {
            $expired += $runner->run($organizationId, fn () => $service->expireOffers());
        }
        $this->info("Isteklo ponuda: {$expired}.");

        return self::SUCCESS;
    }
}
