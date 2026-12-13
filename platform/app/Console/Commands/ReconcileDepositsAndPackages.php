<?php

namespace App\Console\Commands;

use App\Domain\Billing\Deposits\DepositService;
use App\Domain\Billing\Packages\PackageService;
use App\Support\Tenancy\TenantRunner;
use Illuminate\Console\Command;

/**
 * E-02: istek nenaplaćenih depozita, razrješenje depozita otkazanih/propuštenih termina (povrat ili zadržavanje po
 * pravilu usluge) i istek paketa. Radi po ambulanti pod njenim RLS kontekstom; ambulanta bez uključene funkcije se
 * preskače. Idempotentno.
 */
class ReconcileDepositsAndPackages extends Command
{
    protected $signature = 'deposits:reconcile';

    protected $description = 'Istek depozita, povrat/zadržavanje depozita otkazanih termina i istek paketa.';

    public function handle(TenantRunner $runner, DepositService $deposits, PackageService $packages): int
    {
        if (! (bool) config('deposits.enabled', false)) {
            $this->info('Depoziti i paketi su isključeni (deposits_packages).');

            return self::SUCCESS;
        }

        $expired = 0;
        $resolved = 0;
        $packagesExpired = 0;
        $runner->eachOrganization(function () use ($deposits, $packages, &$expired, &$resolved, &$packagesExpired): void {
            $r = $deposits->reconcile();
            $expired += $r['expired'];
            $resolved += $r['resolved'];
            $packagesExpired += $packages->expireDue();
        });

        $this->info(sprintf('Depoziti: istekla %d, razriješeno %d; paketa isteklo %d.', $expired, $resolved, $packagesExpired));

        return self::SUCCESS;
    }
}
