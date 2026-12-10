<?php

namespace App\Console\Commands;

use App\Domain\Notifications\Marketing\RecallInviteService;
use App\Support\Privacy\OrganizationRunner;
use Illuminate\Console\Command;

class SendRecallInvites extends Command
{
    protected $signature = 'animals:recall-invites {--months=12 : Mjeseci od zadnje završene posjete} {--cooldown=180 : Minimalan razmak između poziva za istog ljubimca (dani)}';

    protected $description = 'Šalje poziv na kontrolu ili revakcinaciju samo vlasnicima s marketinškim pristankom (namjena recall).';

    public function handle(RecallInviteService $recall, OrganizationRunner $runner): int
    {
        $months = max(1, (int) $this->option('months'));
        $cooldown = max(1, (int) $this->option('cooldown'));
        $sent = 0;

        foreach ($runner->organizationIds() as $organizationId) {
            $sent += $runner->run($organizationId, function () use ($recall, $organizationId, $months, $cooldown): int {
                $count = 0;

                foreach ($recall->due($organizationId, $months) as $row) {
                    if ($row['consented'] && $recall->invite($row['owner'], $row['animal'], $row['template'], $cooldown)) {
                        $count++;
                    }
                }

                return $count;
            });
        }

        $this->info(sprintf('Poslano %d poziva.', $sent));

        return self::SUCCESS;
    }
}
