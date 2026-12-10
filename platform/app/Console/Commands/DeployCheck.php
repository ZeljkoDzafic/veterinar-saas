<?php

namespace App\Console\Commands;

use App\Support\Deploy\DeployChecker;
use Illuminate\Console\Command;

class DeployCheck extends Command
{
    protected $signature = 'deploy:check';

    protected $description = 'Release gate: fails (exit 1) when a production safety requirement is not met';

    public function handle(DeployChecker $checker): int
    {
        $failed = 0;
        foreach ($checker->run() as $name => [$ok, $message]) {
            $ok ? $this->info("[ OK ] {$name}: {$message}") : $this->error("[FAIL] {$name}: {$message}");
            $failed += $ok ? 0 : 1;
        }

        $failed === 0
            ? $this->info('deploy:check passed')
            : $this->error("deploy:check failed ({$failed} problem(s)); do not release");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
