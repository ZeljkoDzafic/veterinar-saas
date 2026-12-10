<?php

namespace App\Console\Commands;

use App\Support\Audit\AuditPartitions;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the monthly partitions of audit_logs ahead of time (A-13, AUDIT N12) and reports
 * retention candidates.
 *
 * Creating partitions needs no DDL rights: ensure_audit_log_partition() is SECURITY DEFINER, so
 * the scheduler can run this as the unprivileged app role. Retention is deliberately conservative
 * (the audit trail is append-only, Constitution §4): nothing is ever deleted. With
 * --detach-expired a partition older than the retention window is DETACHED (it stays as a
 * standalone table for archival; the retention period itself is NEPOTVRĐEN and configured in
 * config/audit.php) and this needs the privileged migration connection.
 */
class ManageAuditPartitions extends Command
{
    protected $signature = 'audit:partitions
        {--ahead= : Months ahead to create (default config audit.partitions_ahead)}
        {--detach-expired : Detach (never drop) partitions older than the retention window; needs the owner connection}';

    protected $description = 'Create upcoming monthly audit_logs partitions and report/detach expired ones';

    public function handle(): int
    {
        $ahead = (int) ($this->option('ahead') ?? config('audit.partitions_ahead', 3));
        $first = CarbonImmutable::now('UTC')->startOfMonth();

        $partitions = app(AuditPartitions::class);
        for ($i = 0; $i <= $ahead; $i++) {
            $this->line('partition ready: '.$partitions->ensure($first->addMonths($i)));
        }

        $default = $partitions->defaultRows();
        if ($default > 0) {
            $this->error("audit_logs_default holds {$default} row(s): a month had no partition when they were written. Move them before creating that month (see docs/DEPLOYMENT.md).");
        }

        return $this->retention() && $default === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function retention(): bool
    {
        $months = config('audit.retention_months');
        if ($months === null) {
            $this->info('retention: keep forever (audit.retention_months is not set; the period is a legal decision, NEPOTVRĐENO)');

            return true;
        }

        $cutoff = CarbonImmutable::now('UTC')->startOfMonth()->subMonths((int) $months);
        $expired = DB::select(
            "SELECT c.relname AS name FROM pg_inherits i JOIN pg_class c ON c.oid = i.inhrelid
             WHERE i.inhparent = 'audit_logs'::regclass AND c.relname ~ '^audit_logs_p[0-9]{6}$'
               AND to_date(substr(c.relname, 13), 'YYYYMM') < ?::date ORDER BY 1",
            [$cutoff->toDateString()],
        );

        foreach ($expired as $row) {
            if (! $this->option('detach-expired')) {
                $this->warn("retention candidate (older than {$months} months): {$row->name}");

                continue;
            }

            $connection = config('database.migration_connection');
            DB::connection(is_string($connection) ? $connection : null)->statement("ALTER TABLE audit_logs DETACH PARTITION {$row->name}");
            $this->info("detached {$row->name} (kept as a standalone table; archive it, do not drop it without a decision)");
        }

        return true;
    }
}
