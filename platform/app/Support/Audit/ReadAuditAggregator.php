<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Collects "record was read" facts during a request and writes ONE audit row per entity type
 * when flushed (listing 100 vaccinations must not create 100 rows, but the fact that these
 * ids were read by this user must be provable). Only authenticated reads are recorded.
 */
class ReadAuditAggregator
{
    private const MAX_IDS = 100;

    /** @var array<string, array{org: int|string|null, ids: array<int|string, true>, count: int, table: string}> */
    private array $buffer = [];

    public function __construct(private readonly AuditLogger $audit) {}

    public function remember(Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $table = $model->getTable();
        $org = $model->getAttribute('organization_id');
        $key = $table.'|'.($org ?? '');

        $this->buffer[$key] ??= ['org' => $org, 'ids' => [], 'count' => 0, 'table' => $table];
        $this->buffer[$key]['count']++;
        if (count($this->buffer[$key]['ids']) < self::MAX_IDS) {
            $this->buffer[$key]['ids'][$model->getKey()] = true;
        }
    }

    public function flush(): void
    {
        $buffer = $this->buffer;
        $this->buffer = [];

        foreach ($buffer as $entry) {
            $ids = array_keys($entry['ids']);
            try {
                $this->audit->record(
                    $entry['table'].'.read',
                    null,
                    ['count' => $entry['count'], 'ids' => $ids],
                    organizationId: $entry['org'],
                    entityId: count($ids) === 1 ? $ids[0] : null,
                    entityType: $entry['table'],
                );
            } catch (\Throwable $e) {
                // Never take the request down for a failed read audit, but never swallow it silently.
                Log::critical('Read audit write failed', ['table' => $entry['table'], 'exception' => $e::class]);
            }
        }
    }

    public function pending(): int
    {
        return count($this->buffer);
    }
}
