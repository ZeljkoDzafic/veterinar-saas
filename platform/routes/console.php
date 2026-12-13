<?php

use App\Domain\Events\OutboxDispatcher;
use App\Jobs\FiscalizeInvoice;
use App\Models\Animal;
use App\Models\EmergencyCase;
use App\Models\FiscalizationLog;
use App\Services\InventoryService;
use App\Services\VaccinationService;
use App\Support\Tenancy\SystemContext;
use App\Support\Tenancy\TenantRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Every scheduled command below exists (SchedulerTest checks this). Open items: appointment
// reminder cascade (D-02) and duty-shift checks, see .specify/specs/004-competitive-parity/tasks.md.
Schedule::command('vaccination:reminders')->dailyAt('06:00')->withoutOverlapping();

// Every command below runs per organization under that organization's RLS context (A-02):
// TenantRunner lists organizations with the system role, the work itself is tenant-scoped.
Artisan::command('vaccination:reminders', function (VaccinationService $service, TenantRunner $runner) {
    $count = 0;
    $runner->eachOrganization(function () use ($service, &$count) {
        $count += $service->processReminders();
    });
    $this->info("Processed {$count} vaccination reminders");
})->describe('Process and send vaccination reminders');

Artisan::command('vaccination:create-reminders', function (VaccinationService $service, TenantRunner $runner) {
    $runner->eachOrganization(function () use ($service) {
        Animal::where('status', 'active')->chunk(100, function ($animals) use ($service) {
            foreach ($animals as $animal) {
                $service->createVaccinationReminders($animal);
            }
        });
    });
    $this->info('Created vaccination reminders for all active animals');
})->describe('Create vaccination reminders for all active animals');

Artisan::command('inventory:check-stock {--org= : Organization ID (default: all active organizations)}', function (InventoryService $service, TenantRunner $runner) {
    $only = $this->option('org') ? [(int) $this->option('org')] : null;

    $runner->eachOrganization(function (int $orgId) use ($service) {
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
    }, $only);
})->describe('Check inventory stock levels, expiring items, and recalls');

Artisan::command('emergency:cleanup {--days=30 : Days to keep}', function () {
    $days = $this->option('days');
    // Unrouted public cases have no organization: cross-tenant retention job, system scope.
    $deleted = SystemContext::run(fn () => EmergencyCase::withoutGlobalScopes()
        ->whereIn('status', ['completed', 'cancelled', 'referred'])
        ->where('updated_at', '<', now()->subDays($days))
        ->delete());

    $this->info("Cleaned up {$deleted} old emergency cases");
})->describe('Clean up old emergency cases');

Artisan::command('fiscalization:retry-failed', function (TenantRunner $runner) {
    $queued = 0;
    $skipped = 0;
    $runner->eachOrganization(function (int $orgId) use (&$queued, &$skipped) {
        $logs = FiscalizationLog::where('status', 'failed')
            ->where('requested_at', '>', now()->subDays(7))
            ->get();

        foreach ($logs->unique('invoice_id') as $log) {
            // Fail-closed: a disabled jurisdiction is never retried, and nothing is invented.
            if (! FiscalizeInvoice::isEnabled()) {
                $skipped++;

                continue;
            }
            FiscalizeInvoice::dispatch($log->invoice_id, $orgId);
            $queued++;
        }
    });

    $this->info("Queued {$queued} fiscalization retries, skipped {$skipped} (jurisdiction disabled)");
})->describe('Retry failed fiscalizations (fail-closed: only for enabled jurisdictions)');

Artisan::command('outbox:dispatch {--limit=100 : Maksimalan broj događaja po pokretanju}', function (OutboxDispatcher $dispatcher) {
    // The outbox is a cross-tenant queue by design (events carry their own organization_id).
    $result = SystemContext::run(fn () => $dispatcher->process((int) $this->option('limit')));

    $this->info("Outbox: processed {$result['processed']}, failed {$result['failed']}");
})->describe('Dispatch pending domain outbox events');

Schedule::command('outbox:dispatch')->everyMinute()->withoutOverlapping();

// Termini kojima je isteklo vrijeme, a pregled nije zavrsen -> "probijen termin" (006-tender-groups-warehouses).
Schedule::command('appointments:mark-slot-exceeded')->everyFiveMinutes()->withoutOverlapping();

// Port iz dental-saas: brisanje naloga vlasnika nakon grace perioda (dnevno).
Schedule::command('owners:process-account-requests')->dailyAt('03:30')->withoutOverlapping();

// Marketing (samo uz pristanak): rođendanske čestitke dnevno, pozivi na kontrolu sedmično.
Schedule::command('animals:birthday-greetings')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('animals:recall-invites')->weeklyOn(1, '09:30')->withoutOverlapping();

// Dijeljenje kartona uz saglasnost: označi istekle (čitač ionako provjerava rok).
Schedule::command('consents:expire-shares')->hourly()->withoutOverlapping();

// Retention: dnevni dry-run (samo broji); --apply tek kad RETENTION_APPLY=true. Nikad ne briše.
Schedule::command('documents:retention-review'.(config('retention.apply') ? ' --apply' : ''))->dailyAt('04:00')->withoutOverlapping();

// audit_logs partitions: create upcoming months daily (no DDL rights needed, SECURITY DEFINER function).
Schedule::command('audit:partitions')->dailyAt('02:10')->withoutOverlapping();

// B-02: cross-tenant and per-organization housekeeping that existed but was never scheduled.
Schedule::command('inventory:check-stock')->dailyAt('06:30')->withoutOverlapping();
Schedule::command('emergency:cleanup')->dailyAt('02:40')->withoutOverlapping();
Schedule::command('fiscalization:retry-failed')->everyFifteenMinutes()->withoutOverlapping();

// D-02: appointment reminder cascade (idempotent per appointment and window).
Schedule::command('appointments:send-reminders')->everyFifteenMinutes()->withoutOverlapping();

// D-03: unanswered waitlist offers expire and pass on.
Schedule::command('waitlist:process')->everyTenMinutes()->withoutOverlapping();

// TB-13: fotografije izgubljenih ljubimaca ne nadžive prijavu.
Schedule::command('lost-pets:purge-photos')->dailyAt('03:30')->withoutOverlapping();

// E-02: depoziti i paketi (iza zastavice `deposits_packages`; isključeno = ništa se ne radi).
Schedule::command('deposits:reconcile')->everyFifteenMinutes()->withoutOverlapping();
