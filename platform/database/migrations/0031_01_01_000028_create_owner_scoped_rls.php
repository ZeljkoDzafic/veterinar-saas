<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// A-10 (AUDIT N4): owner portal under row level security.
//
// A portal request carries NO organization context (org GUC = '0': nothing org-wide is visible).
// It carries ONE new context value, `app.current_owner_id`, set by the portal middleware only
// after the token, its abilities and the owner row were verified. The policies below are
// additive (PostgreSQL ORs permissive policies) and each of them compares against that single
// owner id: no owner id in the context means no row, in staff requests as well.
//
//   SELECT   own owners row, own animals (animals.owner_id or an owner_animal link), the records
//            of those animals (signed clinical records only), own appointments/encounters,
//            consents, marketing consents, sharing requests, certificates; the staff and service
//            names that appear in the owner's own visits; the owner's own organization.
//   UPDATE   own consents and marketing consents only (revoke).
//   INSERT   own consents / marketing consents (organization = the owner's organization) and the
//            matching audit rows; nothing else.
// The owner can neither list, count nor touch anything of another owner or organization.
return new class extends Migration
{
    private const OWN = 'app_current_owner_id()';

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE FUNCTION app_current_owner_id() RETURNS bigint
            LANGUAGE sql STABLE
            AS $$ SELECT NULLIF(current_setting('app.current_owner_id', true), '')::bigint $$;

        CREATE OR REPLACE FUNCTION app_current_owner_org_id() RETURNS bigint
            LANGUAGE sql STABLE
            AS $$ SELECT o.organization_id FROM owners o WHERE o.id = app_current_owner_id() $$;

        -- Animals the context owner may see. SECURITY INVOKER: animals' own RLS still applies; the
        -- animals policy below does not call this function, so there is no policy recursion.
        CREATE OR REPLACE FUNCTION app_current_owner_animal_ids() RETURNS SETOF bigint
            LANGUAGE sql STABLE
            AS $$
                SELECT a.id FROM animals a
                WHERE a.deleted_at IS NULL
                  AND (a.owner_id = app_current_owner_id()
                       OR EXISTS (SELECT 1 FROM owner_animal oa WHERE oa.animal_id = a.id AND oa.owner_id = app_current_owner_id()))
            $$;
        SQL);

        $own = self::OWN;
        $animals = '(SELECT app_current_owner_animal_ids())';

        $select = [
            'owners' => "id = {$own} AND deleted_at IS NULL",
            'animals' => "deleted_at IS NULL AND (owner_id = {$own}
                OR EXISTS (SELECT 1 FROM owner_animal oa WHERE oa.animal_id = animals.id AND oa.owner_id = {$own}))",
            'owner_animal' => "owner_id = {$own}",
            'appointments' => "owner_id = {$own} AND deleted_at IS NULL",
            'encounters' => "owner_id = {$own} AND deleted_at IS NULL",
            'clinical_records' => "status = 'signed' AND animal_id IN {$animals}",
            'vaccinations' => "deleted_at IS NULL AND animal_id IN {$animals}",
            'medications' => "deleted_at IS NULL AND animal_id IN {$animals}",
            'lab_results' => "animal_id IN {$animals}",
            'vaccination_certificates' => "owner_id = {$own}",
            'consents' => "owner_id = {$own}",
            'marketing_consents' => "owner_id = {$own}",
            'data_sharing_requests' => "owner_id = {$own}",
            // Names that appear in the owner's own visits (never the whole staff list).
            'practitioners' => "id IN (SELECT e.practitioner_id FROM encounters e WHERE e.owner_id = {$own} AND e.practitioner_id IS NOT NULL
                UNION SELECT ap.practitioner_id FROM appointments ap WHERE ap.owner_id = {$own} AND ap.practitioner_id IS NOT NULL)",
            'services' => "id IN (SELECT ap.service_id FROM appointments ap WHERE ap.owner_id = {$own})",
            'organizations' => "id = app_current_owner_org_id()
                OR id IN (SELECT d.target_organization_id FROM data_sharing_requests d WHERE d.owner_id = {$own})",
        ];
        foreach ($select as $table => $using) {
            DB::statement("DROP POLICY IF EXISTS {$table}_owner_select ON {$table}");
            DB::statement("CREATE POLICY {$table}_owner_select ON {$table} FOR SELECT USING ({$using})");
        }

        // Consent-like tables: the owner may record and revoke their own, in their own organization.
        foreach (['consents', 'marketing_consents'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_owner_insert ON {$table}");
            DB::statement("DROP POLICY IF EXISTS {$table}_owner_update ON {$table}");
            DB::statement("CREATE POLICY {$table}_owner_insert ON {$table} FOR INSERT
                WITH CHECK (owner_id = {$own} AND organization_id = app_current_owner_org_id())");
            DB::statement("CREATE POLICY {$table}_owner_update ON {$table} FOR UPDATE
                USING (owner_id = {$own})
                WITH CHECK (owner_id = {$own} AND organization_id = app_current_owner_org_id())");
        }

        // Audit of the owner's own actions (append-only table: INSERT only; reading stays org-only).
        DB::statement('DROP POLICY IF EXISTS audit_logs_owner_insert ON audit_logs');
        DB::statement("CREATE POLICY audit_logs_owner_insert ON audit_logs FOR INSERT
            WITH CHECK (organization_id = app_current_owner_org_id())");

        DB::statement('DROP POLICY IF EXISTS consent_audit_log_owner_select ON consent_audit_log');
        DB::statement('DROP POLICY IF EXISTS consent_audit_log_owner_insert ON consent_audit_log');
        DB::statement("CREATE POLICY consent_audit_log_owner_select ON consent_audit_log FOR SELECT
            USING (EXISTS (SELECT 1 FROM consents c WHERE c.id = consent_audit_log.consent_id AND c.owner_id = {$own}))");
        DB::statement("CREATE POLICY consent_audit_log_owner_insert ON consent_audit_log FOR INSERT
            WITH CHECK (EXISTS (SELECT 1 FROM consents c WHERE c.id = consent_audit_log.consent_id AND c.owner_id = {$own}))");
    }

    public function down(): void
    {
        // no-op: narrower policies are retained
    }
};
