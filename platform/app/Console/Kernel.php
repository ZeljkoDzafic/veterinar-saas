<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('vaccination:check-reminders')->dailyAt('06:00');
        $schedule->command('appointment:send-reminders')->hourly();
        $schedule->command('emergency:check-duty-shifts')->everyFiveMinutes();
        $schedule->command('inventory:check-expiry')->dailyAt('02:00');
        $schedule->command('fiscalization:process-queue')->everyMinute();
        $schedule->command('audit:cleanup')->weekly();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
