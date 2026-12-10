<?php

namespace App\Console\Commands;

use App\Domain\Documents\RetentionReport;
use Illuminate\Console\Command;

/** Izvještaj o retention stanju (samo čitanje; ne mijenja ništa). `--json` za ops alate. */
class DocumentRetentionReport extends Command
{
    protected $signature = 'documents:retention-report {--json : Ispis kao JSON}';

    protected $description = 'Izvještaj: koliko je dokumenata po ambulanti označeno za uklanjanje, isteklo i zabilježeno (samo brojevi)';

    public function handle(RetentionReport $report): int
    {
        $rows = $report->rows();

        if ($this->option('json')) {
            $this->line((string) json_encode($rows, JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->table(['Ambulanta', 'Označeno', 'Isteklo', 'Zabilježeno', 'Najraniji rok'], array_map(
            fn (array $r): array => [$r['organization'], $r['marked'], $r['eligible'], $r['flagged'], $r['next_retain_until'] ?? '-'],
            $rows,
        ));

        return self::SUCCESS;
    }
}
