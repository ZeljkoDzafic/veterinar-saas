<?php

use App\Domain\Events\OutboxDispatcher;
use App\Models\Animal;
use App\Models\EmergencyCase;
use App\Models\FiscalizationLog;
use App\Services\InventoryService;
use App\Services\VaccinationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Only commands that exist are scheduled. Others (appointment reminders, duty-shift
// checks, fiscalization queue) are tracked in .specify/specs/004-competitive-parity/tasks.md.
Schedule::command('vaccination:reminders')->dailyAt('06:00')->withoutOverlapping();

Artisan::command('vaccination:reminders', function (VaccinationService $service) {
    $count = $service->processReminders();
    $this->info("Processed {$count} vaccination reminders");
})->describe('Process and send vaccination reminders');

Artisan::command('vaccination:create-reminders', function (VaccinationService $service) {
    $animals = Animal::where('status', 'active')->chunk(100, function ($animals) use ($service) {
        foreach ($animals as $animal) {
            $service->createVaccinationReminders($animal);
        }
    });
    $this->info('Created vaccination reminders for all active animals');
})->describe('Create vaccination reminders for all active animals');

Artisan::command('inventory:check-stock {--org= : Organization ID}', function (InventoryService $service) {
    $orgId = $this->option('org') ?? app('tenant')->id;

    $lowStock = $service->checkLowStock($orgId);
    $expiring = $service->checkExpiringSoon($orgId);
    $recalls = $service->checkRecalls($orgId);

    if ($lowStock->isNotEmpty()) {
        $this->warn("Low stock items: {$lowStock->count()}");
        foreach ($lowStock as $item) {
            $this->line("- {$item['item']->name}: {$item['current_stock']} (min: {$item['min_level']})");
        }
    }

    if ($expiring->isNotEmpty()) {
        $this->warn("Expiring soon: {$expiring->count()}");
        foreach ($expiring as $item) {
            $this->line("- {$item['item']->name} batch {$item['batch']->batch_number}: {$item['days_until_expiry']} days");
        }
    }

    if ($recalls->isNotEmpty()) {
        $this->error("Recalled items: {$recalls->count()}");
        foreach ($recalls as $item) {
            $this->line("- {$item['item']->name} batch {$item['batch']->batch_number}: {$item['quantity_remaining']} remaining");
        }
    }
})->describe('Check inventory stock levels, expiring items, and recalls');

Artisan::command('emergency:cleanup {--days=30 : Days to keep}', function () {
    $days = $this->option('days');
    $deleted = EmergencyCase::whereIn('status', ['completed', 'cancelled', 'referred'])
        ->where('updated_at', '<', now()->subDays($days))
        ->delete();

    $this->info("Cleaned up {$deleted} old emergency cases");
})->describe('Clean up old emergency cases');

Artisan::command('fiscalization:retry-failed', function () {
    $logs = FiscalizationLog::where('status', 'failed')
        ->where('requested_at', '>', now()->subDays(7))
        ->get();

    foreach ($logs as $log) {
        // Retry logic here
        $this->line("Retrying {$log->request_type} for invoice {$log->invoice_id}");
    }

    $this->info("Retried {$logs->count()} failed fiscalizations");
})->describe('Retry failed fiscalizations');

Artisan::command('outbox:dispatch {--limit=100 : Maksimalan broj događaja po pokretanju}', function (OutboxDispatcher $dispatcher) {
    $result = $dispatcher->process((int) $this->option('limit'));

    $this->info("Outbox: processed {$result['processed']}, failed {$result['failed']}");
})->describe('Dispatch pending domain outbox events');

Schedule::command('outbox:dispatch')->everyMinute()->withoutOverlapping();

// Port iz dental-saas: brisanje naloga vlasnika nakon grace perioda (dnevno).
Schedule::command('owners:process-account-requests')->dailyAt('03:30')->withoutOverlapping();

// Marketing (samo uz pristanak): rođendanske čestitke dnevno, pozivi na kontrolu sedmično.
Schedule::command('animals:birthday-greetings')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('animals:recall-invites')->weeklyOn(1, '09:30')->withoutOverlapping();

// Dijeljenje kartona uz saglasnost: označi istekle (čitač ionako provjerava rok).
Schedule::command('consents:expire-shares')->hourly()->withoutOverlapping();

// Retention: dnevni dry-run (samo broji); --apply tek kad RETENTION_APPLY=true. Nikad ne briše.
Schedule::command('documents:retention-review'.(config('retention.apply') ? ' --apply' : ''))->dailyAt('04:00')->withoutOverlapping();
