<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// A-02 / A-07 (AUDIT-2026-12 S1, S3, S9): zatvaranje preostalih RLS rupa.
//
// GUC-ovi koje postavlja aplikacija (App\Support\Tenancy\TenantContext):
//   app.current_organization_id  aktivna organizacija (clanstvo provjereno u aplikaciji)
//   app.current_user_id          autentifikovani korisnik
//   app.is_platform_admin        'on' samo u platform panelu, nakon provjere role
//
// Platform admin dobija DB-nivo pristup SAMO nekliničkim tabelama (organizations, users,
// memberships, user_organizations, user_roles, organization_locales, globalni katalozi).
// Klinicke tabele nemaju platform klauzulu: bez implicitnog kliničkog pristupa (spec 003).
return new class extends Migration
{
    private const ORG = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";

    private const USR = "NULLIF(current_setting('app.current_user_id', true), '')::bigint";

    private const PLATFORM = "COALESCE(current_setting('app.is_platform_admin', true), '') = 'on'";

    public function up(): void
    {
        $org = self::ORG;
        $usr = self::USR;
        $platform = self::PLATFORM;

        // memberships (pretplata) i organization_locales: nedostajali RLS (S3).
        foreach (['memberships', 'organization_locales'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("DROP POLICY IF EXISTS {$table}_org_isolation ON {$table}");
            DB::statement("CREATE POLICY {$table}_org_isolation ON {$table}
                USING (organization_id = {$org} OR {$platform})
                WITH CHECK (organization_id = {$org} OR {$platform})");
        }

        // Djecije tabele bez organization_id: pristup prati roditelja.
        $children = [
            'owner_locales' => ['owner_id', 'owners'],
            'animal_locales' => ['animal_id', 'animals'],
            'practitioner_locales' => ['practitioner_id', 'practitioners'],
            'room_locales' => ['room_id', 'rooms'],
            'service_locales' => ['service_id', 'services'],
            'service_resources' => ['service_id', 'services'],
            'directory_listing_locales' => ['directory_listing_id', 'directory_listings'],
            'marketplace_item_locales' => ['marketplace_item_id', 'marketplace_items'],
        ];
        foreach ($children as $table => [$fk, $parent]) {
            if (! $this->tableExists($table)) {
                continue;
            }
            $this->parentPolicy($table, $fk, $parent);
        }

        // consent_audit_log: imao RLS bez politike; prati consent.
        $this->parentPolicy('consent_audit_log', 'consent_id', 'consents');

        // Globalni katalozi: citanje za sve, pisanje samo platform admin (ranije je svaki tenant mogao pisati).
        foreach (['vaccines', 'species', 'breeds', 'roles'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_global_read ON {$table}");
            DB::statement("DROP POLICY IF EXISTS {$table}_platform_write ON {$table}");
            DB::statement("CREATE POLICY {$table}_global_read ON {$table} FOR SELECT USING (true)");
            DB::statement("CREATE POLICY {$table}_platform_write ON {$table} FOR ALL USING ({$platform}) WITH CHECK ({$platform})");
        }

        // organizations: korisnik vidi organizacije cijim je clanom; pisanje samo aktivna org ili platform.
        DB::statement('DROP POLICY IF EXISTS org_isolation ON organizations');
        DB::statement('DROP POLICY IF EXISTS organizations_select ON organizations');
        DB::statement('DROP POLICY IF EXISTS organizations_write ON organizations');
        DB::statement("CREATE POLICY organizations_select ON organizations FOR SELECT
            USING (id = {$org}
                OR id IN (SELECT uo.organization_id FROM user_organizations uo WHERE uo.user_id = {$usr})
                OR {$platform})");
        DB::statement("CREATE POLICY organizations_write ON organizations FOR ALL
            USING (id = {$org} OR {$platform})
            WITH CHECK (id = {$org} OR {$platform})");

        // users: sebe, kolege iz aktivne organizacije, platform admin; INSERT kad postoji kontekst (pozivnica).
        DB::statement('DROP POLICY IF EXISTS user_org_isolation ON users');
        DB::statement('DROP POLICY IF EXISTS users_select ON users');
        DB::statement('DROP POLICY IF EXISTS users_insert ON users');
        DB::statement('DROP POLICY IF EXISTS users_modify ON users');
        DB::statement("CREATE POLICY users_select ON users FOR SELECT
            USING (id = {$usr}
                OR {$platform}
                OR EXISTS (SELECT 1 FROM user_organizations uo WHERE uo.user_id = users.id AND uo.organization_id = {$org}))");
        DB::statement("CREATE POLICY users_insert ON users FOR INSERT WITH CHECK ({$org} IS NOT NULL OR {$platform})");
        DB::statement("CREATE POLICY users_modify ON users FOR UPDATE
            USING (id = {$usr} OR {$platform}
                OR EXISTS (SELECT 1 FROM user_organizations uo WHERE uo.user_id = users.id AND uo.organization_id = {$org}))
            WITH CHECK (id = {$usr} OR {$platform}
                OR EXISTS (SELECT 1 FROM user_organizations uo WHERE uo.user_id = users.id AND uo.organization_id = {$org}))");

        foreach (['user_organizations', 'user_roles'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_isolation ON {$table}");
            DB::statement("CREATE POLICY {$table}_isolation ON {$table}
                USING (user_id = {$usr} OR organization_id = {$org} OR {$platform})
                WITH CHECK (organization_id = {$org} OR {$platform})");
        }

        // audit_logs: citanje samo organizacije; INSERT dozvoljen i za platformske dogadjaje (organization_id NULL).
        // Bez platform klauzule na citanje klinickih audit tragova drugih organizacija.
        DB::statement('DROP POLICY IF EXISTS audit_logs_isolation ON audit_logs');
        DB::statement('DROP POLICY IF EXISTS audit_logs_select ON audit_logs');
        DB::statement('DROP POLICY IF EXISTS audit_logs_insert ON audit_logs');
        DB::statement("CREATE POLICY audit_logs_select ON audit_logs FOR SELECT USING (organization_id = {$org})");
        DB::statement("CREATE POLICY audit_logs_insert ON audit_logs FOR INSERT
            WITH CHECK (organization_id IS NULL OR organization_id = {$org})");

        // emergency_cases: javni hitni slucaj nastaje bez organizacije; vidi ga i organizacija kojoj je rutiran.
        DB::statement('DROP POLICY IF EXISTS emergency_cases_org_isolation ON emergency_cases');
        DB::statement("CREATE POLICY emergency_cases_org_isolation ON emergency_cases
            USING (organization_id = {$org} OR routed_to_organization_id = {$org})
            WITH CHECK (organization_id = {$org} OR routed_to_organization_id = {$org})");
    }

    public function down(): void
    {
        // no-op: ojacane politike se ne vracaju na slabije stanje
    }

    private function parentPolicy(string $table, string $fk, string $parent): void
    {
        $org = self::ORG;
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        DB::statement("DROP POLICY IF EXISTS {$table}_parent_isolation ON {$table}");
        DB::statement("CREATE POLICY {$table}_parent_isolation ON {$table}
            USING (EXISTS (SELECT 1 FROM {$parent} p WHERE p.id = {$table}.{$fk} AND p.organization_id = {$org}))
            WITH CHECK (EXISTS (SELECT 1 FROM {$parent} p WHERE p.id = {$table}.{$fk} AND p.organization_id = {$org}))");
    }

    private function tableExists(string $table): bool
    {
        return DB::selectOne('SELECT to_regclass(?) AS name', ["public.{$table}"])->name !== null;
    }
};
