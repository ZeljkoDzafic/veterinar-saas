<?php

namespace App\Support\Audit;

use App\Support\Tenancy\SystemContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * State of the monthly audit_logs partitions (A-13). Reads that must see ALL organizations'
 * rows (is the default partition empty?) use the reviewed system scope and count only: no audit
 * content ever leaves this class.
 */
class AuditPartitions
{
    public function isPartitioned(): bool
    {
        return DB::selectOne("SELECT relkind FROM pg_class WHERE oid = to_regclass('public.audit_logs')")?->relkind === 'p';
    }

    /** @return list<string> names like audit_logs_p202612 */
    public function monthlyPartitions(): array
    {
        return array_map(fn ($r) => (string) $r->name, DB::select(
            "SELECT c.relname AS name FROM pg_inherits i JOIN pg_class c ON c.oid = i.inhrelid
             WHERE i.inhparent = to_regclass('public.audit_logs') AND c.relname ~ '^audit_logs_p[0-9]{6}\$' ORDER BY 1",
        ));
    }

    public function nameFor(CarbonImmutable $month): string
    {
        return 'audit_logs_p'.$month->format('Ym');
    }

    /** Months from this one through $ahead months from now whose partition does not exist. @return list<string> */
    public function missing(int $ahead): array
    {
        $existing = $this->monthlyPartitions();
        $first = CarbonImmutable::now('UTC')->startOfMonth();
        $missing = [];
        for ($i = 0; $i <= $ahead; $i++) {
            $name = $this->nameFor($first->addMonths($i));
            if (! in_array($name, $existing, true)) {
                $missing[] = $name;
            }
        }

        return $missing;
    }

    /** Number of rows that landed in the DEFAULT partition (a month nobody created in time). */
    public function defaultRows(): int
    {
        return (int) SystemContext::run(fn () => DB::selectOne(
            "SELECT count(*) AS n FROM audit_logs WHERE tableoid = to_regclass('public.audit_logs_default')",
        ))->n;
    }

    public function ensure(CarbonImmutable $month): string
    {
        return (string) DB::selectOne('SELECT ensure_audit_log_partition(?::date) AS name', [$month->startOfMonth()->toDateString()])->name;
    }
}
