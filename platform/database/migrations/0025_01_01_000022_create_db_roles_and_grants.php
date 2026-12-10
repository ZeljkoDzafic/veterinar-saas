<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// A-02 (AUDIT-2026-12 S1): aplikaciona DB rola NOSUPERUSER NOBYPASSRLS + sistemska rola.
//
// Role su cluster-level; produkcija ih pravi db/bootstrap.sql (superuser). Ova migracija ih
// pravi samo ako fale i ako migration rola smije (dev/test), a grantove daje uvijek.
// Ako uloge ne mogu nastati, migracija ne pada: deploy:check ce reci da fali (fail-closed).
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'veterinar_system') THEN
                    CREATE ROLE veterinar_system NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE BYPASSRLS;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'veterinar_app') THEN
                    CREATE ROLE veterinar_app NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
                END IF;
            EXCEPTION WHEN insufficient_privilege THEN
                RAISE NOTICE 'Cannot create roles; run db/bootstrap.sql as superuser.';
            END;
        END
        $$;
        SQL);

        if (! $this->roleExists('veterinar_app') || ! $this->roleExists('veterinar_system')) {
            return;
        }

        // Clanstvo za SET ROLE (bez nasljedjivanja). Idempotentno.
        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            BEGIN
                GRANT veterinar_system TO veterinar_app WITH INHERIT FALSE, SET TRUE;
            EXCEPTION WHEN insufficient_privilege THEN
                RAISE NOTICE 'Cannot grant veterinar_system to veterinar_app; run db/bootstrap.sql.';
            END;
        END
        $$;
        SQL);

        DB::statement('GRANT USAGE ON SCHEMA public TO veterinar_app, veterinar_system');
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO veterinar_app, veterinar_system');
        DB::statement('GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO veterinar_app, veterinar_system');
        DB::statement('ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO veterinar_app, veterinar_system');
        DB::statement('ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO veterinar_app, veterinar_system');

        // Aplikacija ne dira evidenciju migracija.
        DB::statement('REVOKE ALL ON migrations FROM veterinar_app, veterinar_system');

        // Append-only tabele: bez UPDATE/DELETE/TRUNCATE za aplikaciju (uz trigger, drugi sloj).
        foreach (['audit_logs', 'consent_audit_log'] as $table) {
            DB::statement("REVOKE UPDATE, DELETE, TRUNCATE ON {$table} FROM veterinar_app, veterinar_system");
        }
    }

    public function down(): void
    {
        // Uloge i grantovi ostaju (sigurno stanje); brisanje uloga je operativna odluka.
    }

    private function roleExists(string $role): bool
    {
        return DB::selectOne('SELECT 1 AS ok FROM pg_roles WHERE rolname = ?', [$role]) !== null;
    }
};
