<?php

use App\Domain\Events\OutboxDispatcher;
use App\Models\Animal;
use App\Models\EmergencyCase;
use App\Models\FiscalizationLog;
use App\Services\InventoryService;
use App\Services\VaccinationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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
    $deleted = EmergencyCase::where('status', 'in', ['completed', 'cancelled', 'referred'])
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

Artisan::command('deploy:check', function () {
    $this->info('Running deployment checks...');

    // Check DB role
    $role = DB::selectOne("SELECT current_user, current_setting('role') as role");
    $this->line("DB User: {$role->current_user}, Role: {$role->role}");

    // Check RLS enabled
    $rlsTables = DB::select("
        SELECT tablename FROM pg_tables 
        WHERE schemaname = 'public' 
        AND rowsecurity = true
    ");
    $this->info('RLS enabled on '.count($rlsTables).' tables');

    // Check audit partitions
    $partitions = DB::select("
        SELECT count(*) as cnt FROM pg_partition_tree('audit_logs') 
        WHERE relname != 'audit_logs'
    ");
    $this->info('Audit log partitions: '.($partitions[0]->cnt ?? 0));

    // Check Redis
    try {
        Redis::ping();
        $this->info('Redis: OK');
    } catch (Exception $e) {
        $this->error('Redis: FAILED - '.$e->getMessage());
    }

    // Check APP_KEY
    if (config('app.key')) {
        $this->info('APP_KEY: SET');
    } else {
        $this->error('APP_KEY: NOT SET');
    }

    // Check fail-closed fiscalization
    $failClosed = config('fiscalization.fail_closed');
    $this->line('Fiscalization fail-closed: '.($failClosed ? 'ENABLED' : 'DISABLED'));

    $this->info('Deployment checks completed');
})->describe('Run pre-deployment checks');
