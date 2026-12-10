<?php

namespace App\Console\Commands;

use App\Domain\Consent\ConsentSharingService;
use App\Support\Privacy\OrganizationRunner;
use Illuminate\Console\Command;

class ExpireConsentShares extends Command
{
    protected $signature = 'consents:expire-shares';

    protected $description = 'Označava istekle saglasnosti za dijeljenje kartona (pristup je blokiran i prije; ovo čuva evidenciju).';

    public function handle(ConsentSharingService $sharing, OrganizationRunner $runner): int
    {
        $total = 0;

        foreach ($runner->organizationIds() as $organizationId) {
            $total += $runner->run($organizationId, fn () => $sharing->expireDue($organizationId));
        }

        $this->info("Isteklo: {$total}.");

        return self::SUCCESS;
    }
}
