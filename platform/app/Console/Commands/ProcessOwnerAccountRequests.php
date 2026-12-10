<?php

namespace App\Console\Commands;

use App\Domain\Privacy\OwnerAccountRequestService;
use Illuminate\Console\Command;

class ProcessOwnerAccountRequests extends Command
{
    protected $signature = 'owners:process-account-requests';

    protected $description = 'Izvršava dospjela brisanja naloga vlasnika (grace period istekao) i zatvara neiskorištene zahtjeve.';

    public function handle(OwnerAccountRequestService $requests): int
    {
        $result = $requests->processDue();

        $this->info(sprintf('Izvršeno: %d, blokirano (nadolazeći termini): %d, isteklo: %d.', $result['executed'], $result['blocked'], $result['expired']));

        return self::SUCCESS;
    }
}
