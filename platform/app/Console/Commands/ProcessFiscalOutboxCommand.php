<?php

namespace App\Console\Commands;

use App\Domain\Billing\Fiscalization\Ofs\FiscalOutboxProcessor;
use App\Domain\Billing\Fiscalization\Ofs\FiscalRouting;
use App\Support\Tenancy\TenantRunner;
use Illuminate\Console\Command;

/**
 * Obradjuje dospjele fiskalne zahtjeve (pending + needs_reconcile) svih organizacija. Ne radi
 * nista dok je platformski prekidac `enabled` iskljucen.
 */
class ProcessFiscalOutboxCommand extends Command
{
    protected $signature = 'fiscal:process {--organization= : samo ova organizacija}';

    protected $description = 'Salje dospjele fiskalne zahtjeve (outbox) uredjaju.';

    public function handle(FiscalOutboxProcessor $processor): int
    {
        if (! FiscalRouting::globallyEnabled()) {
            $this->info('Fiskalizacija je iskljucena na platformi (enabled=false): nista se ne salje.');

            return self::SUCCESS;
        }

        $onlyOption = $this->option('organization');
        $only = is_scalar($onlyOption) ? (string) $onlyOption : null;
        // Spisak organizacija dolazi iz `organizations` (bez RLS); outbox se cita po organizaciji.
        $ids = is_string($only) && $only !== ''
            ? [$only]
            : app(TenantRunner::class)->organizationIds();

        $total = 0;

        foreach ($ids as $organizationId) {
            $total += $processor->processDue($organizationId);
        }

        $this->info(sprintf('Obradjeno %d zahtjeva.', $total));

        return self::SUCCESS;
    }
}
