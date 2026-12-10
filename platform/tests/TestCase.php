<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase {
        refreshTestDatabase as refreshTestDatabaseTrait;
    }

    protected function refreshTestDatabase(): void
    {
        $migrationConnection = config('database.migration_connection');
        $default = config('database.default');

        // When app runtime role is non-privileged (RLS-safe), run migrations via privileged connection.
        if ($migrationConnection && $migrationConnection !== $default) {
            config(['database.default' => $migrationConnection]);
            DB::purge($migrationConnection);
            DB::setDefaultConnection($migrationConnection);

            $types = DB::select("SELECT typname FROM pg_type WHERE typtype = 'e' AND typnamespace = (SELECT oid FROM pg_namespace WHERE nspname = 'public')");
            foreach ($types as $type) {
                DB::statement("DROP TYPE IF EXISTS {$type->typname} CASCADE");
            }

            Artisan::call('migrate:fresh', [
                '--database' => $migrationConnection,
                '--drop-views' => true,
                '--drop-types' => true,
                '--force' => true,
            ]);

            config(['database.default' => $default]);
            DB::purge($default);
            DB::setDefaultConnection($default);

            return;
        }

        $types = DB::select("SELECT typname FROM pg_type WHERE typtype = 'e' AND typnamespace = (SELECT oid FROM pg_namespace WHERE nspname = 'public')");
        foreach ($types as $type) {
            DB::statement("DROP TYPE IF EXISTS {$type->typname} CASCADE");
        }

        $this->refreshTestDatabaseTrait();
    }
}
