<?php

return [
    // Monthly partitions of audit_logs created ahead of time by `php artisan audit:partitions`.
    'partitions_ahead' => (int) env('AUDIT_PARTITIONS_AHEAD', 3),

    // Months of audit history after which a partition is reported as a retention candidate (and
    // detached with --detach-expired). null = keep forever. The legal retention period is
    // NEPOTVRĐEN and must be decided per jurisdiction; nothing is ever deleted automatically.
    'retention_months' => in_array(env('AUDIT_RETENTION_MONTHS'), [null, ''], true) ? null : (int) env('AUDIT_RETENTION_MONTHS'),
];
