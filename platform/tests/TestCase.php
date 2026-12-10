<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase {
        refreshTestDatabase as refreshTestDatabaseTrait;
    }

    protected function refreshTestDatabase()
    {
        // Drop all ENUM types before running migrations
        // ENUM types are database-level objects not dropped by migrate:fresh
        $types = DB::select("SELECT typname FROM pg_type WHERE typtype = 'e' AND typnamespace = (SELECT oid FROM pg_namespace WHERE nspname = 'public')");
        foreach ($types as $type) {
            DB::statement("DROP TYPE IF EXISTS {$type->typname} CASCADE");
        }

        $this->refreshTestDatabaseTrait();
    }
}
