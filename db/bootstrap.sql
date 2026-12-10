-- Moj Veterinar: jednokratna priprema DB uloga (izvrsava DBA / superuser PRIJE prve migracije).
--
-- Model uloga (A-02, AUDIT-2026-12 S1):
--   veterinar            vlasnik seme; pokrece migracije (migration konekcija). NIJE aplikaciona rola.
--   veterinar_app        runtime rola aplikacije: NOSUPERUSER, NOBYPASSRLS. RLS (FORCE) vazi i za nju.
--   veterinar_system     NOLOGIN, BYPASSRLS. Aplikacija je smije koristiti iskljucivo kroz
--                        App\Support\Tenancy\SystemContext (javni direktorijum, hitni tok, scheduler,
--                        webhookovi nakon provjere potpisa, login lookup). Rola veterinar_app je ClAN
--                        ove role (SET ROLE), ali je ne nasljedjuje.
--
-- Lozinku NE upisuj u repo: proslijedi je kao psql varijablu, npr.
--   psql -v app_password="$(openssl rand -hex 24)" -f db/bootstrap.sql
-- Skripta je idempotentna.

\if :{?app_password}
\else
  \set app_password ''
\endif

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'veterinar_system') THEN
        CREATE ROLE veterinar_system NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE BYPASSRLS;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'veterinar_app') THEN
        CREATE ROLE veterinar_app NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
    END IF;
END
$$;

-- Runtime rola dobija LOGIN tek kad je lozinka proslijedjena.
SELECT (:'app_password' <> '') AS has_password \gset
\if :has_password
  ALTER ROLE veterinar_app LOGIN PASSWORD :'app_password';
\endif

-- SET ROLE na veterinar_system bez nasljedjivanja privilegija (PostgreSQL 16+).
GRANT veterinar_system TO veterinar_app WITH INHERIT FALSE, SET TRUE;

-- Tabele i sekvence dobija migracija 0025 (grants), ovdje samo CONNECT.
SELECT format('GRANT CONNECT ON DATABASE %I TO veterinar_app, veterinar_system', current_database()) \gexec
