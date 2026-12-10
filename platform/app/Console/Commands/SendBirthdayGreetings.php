<?php

namespace App\Console\Commands;

use App\Domain\Notifications\Marketing\BirthdayGreetingService;
use App\Support\Privacy\OrganizationRunner;
use Illuminate\Console\Command;

class SendBirthdayGreetings extends Command
{
    protected $signature = 'animals:birthday-greetings';

    protected $description = 'Šalje rođendansku čestitku za ljubimca vlasnicima s marketinškim pristankom (jednom godišnje).';

    public function handle(BirthdayGreetingService $greetings, OrganizationRunner $runner): int
    {
        $sent = 0;

        foreach ($runner->organizationIds() as $organizationId) {
            $sent += $runner->run($organizationId, function () use ($greetings, $organizationId): int {
                $count = 0;

                foreach ($greetings->due($organizationId) as $row) {
                    $count += $greetings->send($row['owner'], $row['animal']) ? 1 : 0;
                }

                return $count;
            });
        }

        $this->info(sprintf('Poslano %d čestitki.', $sent));

        return self::SUCCESS;
    }
}
