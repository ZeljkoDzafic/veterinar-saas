<?php

namespace App\Console\Commands;

use App\Domain\Notifications\AppointmentReminderService;
use App\Support\Privacy\OrganizationRunner;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Šalje podsjetnike na potvrđene termine (kaskada kanala uz saglasnost vlasnika).';

    public function handle(AppointmentReminderService $service, OrganizationRunner $runner): int
    {
        $sent = 0;
        foreach ($runner->organizationIds() as $organizationId) {
            $sent += $runner->run($organizationId, fn () => $service->sendDue());
        }
        $this->info("Poslano {$sent} podsjetnika.");

        return self::SUCCESS;
    }
}
