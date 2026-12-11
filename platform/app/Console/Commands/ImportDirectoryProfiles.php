<?php

namespace App\Console\Commands;

use App\Domain\Directory\DirectoryImporter;
use App\Support\Tenancy\SystemContext;
use Illuminate\Console\Command;

class ImportDirectoryProfiles extends Command
{
    protected $signature = 'directory:import {file? : CSV putanja (zadano database/data/vet_directory_bih.csv)}';

    protected $description = 'Uvozi javne poslovne podatke veterinarskih ustanova kao nepreuzete profile (idempotentno)';

    public function handle(DirectoryImporter $importer): int
    {
        $file = $this->argument('file') ?: database_path('data/vet_directory_bih.csv');
        $stats = SystemContext::run(fn () => $importer->import($file));
        $this->info(sprintf('Kreirano %d, ažurirano %d, preskočeno %d (nepotpuni profili: %d).', $stats['created'], $stats['updated'], $stats['skipped'], $stats['incomplete']));

        return self::SUCCESS;
    }
}
