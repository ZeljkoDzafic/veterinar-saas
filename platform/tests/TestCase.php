<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    private static bool $typesDropped = false;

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

        // Leftover enum types are dropped once per process, BEFORE the one migrate:fresh. Dropping them
        // again in every test would remove the types the migrations created and make the schema differ
        // from db/schema.sql for every test after the first (SchemaDriftTest).
        if (! self::$typesDropped) {
            $types = DB::select("SELECT typname FROM pg_type WHERE typtype = 'e' AND typnamespace = (SELECT oid FROM pg_namespace WHERE nspname = 'public')");
            foreach ($types as $type) {
                DB::statement("DROP TYPE IF EXISTS {$type->typname} CASCADE");
            }
            self::$typesDropped = true;
        }

        $this->refreshTestDatabaseTrait();
    }
}
