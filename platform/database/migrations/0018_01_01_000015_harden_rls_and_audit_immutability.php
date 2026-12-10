<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// VS-001: harden tenant isolation and audit immutability.
// - FORCE RLS so table owner cannot bypass policies.
// - Fail closed when tenant context is missing/empty.
// - Append-only guard for audit_logs.
return new class extends Migration
{
    public function up(): void
    {
        $tenantTables = [
            'organizations', 'users', 'user_organizations', 'roles', 'user_roles',
            'practitioners', 'rooms', 'schedules', 'absences', 'emergency_duty_shifts',
            'services', 'service_pricing', 'species', 'breeds',
            'owners', 'animals', 'animal_identities', 'owner_animal',
            'encounters', 'clinical_records', 'medications', 'vital_signs', 'lab_results',
            'anesthesia_records', 'surgery_records', 'hospitalization_records',
            'vaccines', 'vaccinations', 'vaccination_reminders', 'deworming', 'vaccination_certificates',
            'appointments', 'recurrence_rules', 'waitlist', 'emergency_cases', 'emergency_routing_log',
            'consents', 'data_sharing_requests', 'consent_audit_log',
            'directory_listings', 'marketplace_items', 'reviews', 'review_helpful_votes',
            'invoices', 'payments', 'fiscalization_log',
            'inventory_items', 'inventory_batches', 'inventory_movements', 'inventory_suppliers',
            'notification_templates', 'notifications', 'documents', 'document_shares',
            'audit_logs',
            'appointment_resources',
        ];

        foreach ($tenantTables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        }

        // Replace key policies with fail-closed NULLIF(...,'') pattern.
        $tenantScoped = [
            'practitioners', 'rooms', 'schedules', 'absences', 'emergency_duty_shifts',
            'services', 'service_pricing',
            'owners', 'animals',
            'encounters', 'clinical_records', 'medications', 'vital_signs', 'lab_results',
            'anesthesia_records', 'surgery_records', 'hospitalization_records',
            'vaccinations', 'vaccination_reminders', 'deworming', 'vaccination_certificates',
            'appointments', 'recurrence_rules', 'waitlist', 'emergency_cases', 'emergency_routing_log',
            'consents', 'data_sharing_requests',
            'directory_listings', 'marketplace_items', 'reviews',
            'invoices', 'payments', 'fiscalization_log',
            'inventory_items', 'inventory_batches', 'inventory_movements', 'inventory_suppliers',
            'notifications', 'documents',
            'appointment_resources',
        ];

        foreach ($tenantScoped as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_org_isolation ON {$table}");
            DB::statement("CREATE POLICY {$table}_org_isolation ON {$table}
                USING (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
                WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");
        }

        // Organizations: visible only to current tenant context (membership checks are app-layer).
        DB::statement('DROP POLICY IF EXISTS org_isolation ON organizations');
        DB::statement("CREATE POLICY org_isolation ON organizations
            USING (id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
            WITH CHECK (id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");

        DB::statement('DROP POLICY IF EXISTS user_org_isolation ON users');
        DB::statement("CREATE POLICY user_org_isolation ON users
            USING (
                id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                OR EXISTS (
                    SELECT 1 FROM user_organizations uo
                    WHERE uo.user_id = users.id
                    AND uo.organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                )
            )");

        DB::statement('DROP POLICY IF EXISTS user_organizations_isolation ON user_organizations');
        DB::statement("CREATE POLICY user_organizations_isolation ON user_organizations
            USING (
                user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                OR organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            )");

        DB::statement('DROP POLICY IF EXISTS user_roles_isolation ON user_roles');
        DB::statement("CREATE POLICY user_roles_isolation ON user_roles
            USING (
                user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                OR organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            )");

        DB::statement('DROP POLICY IF EXISTS owner_animal_isolation ON owner_animal');
        DB::statement("CREATE POLICY owner_animal_isolation ON owner_animal
            USING (owner_id IN (
                SELECT id FROM owners WHERE organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            ))
            WITH CHECK (owner_id IN (
                SELECT id FROM owners WHERE organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            ))");

        DB::statement('DROP POLICY IF EXISTS animal_identities_org_isolation ON animal_identities');
        DB::statement("CREATE POLICY animal_identities_org_isolation ON animal_identities
            USING (animal_id IN (
                SELECT id FROM animals WHERE organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            ))
            WITH CHECK (animal_id IN (
                SELECT id FROM animals WHERE organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            ))");

        DB::statement('DROP POLICY IF EXISTS notification_templates_org_isolation ON notification_templates');
        DB::statement("CREATE POLICY notification_templates_org_isolation ON notification_templates
            USING (
                organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                OR organization_id IS NULL
            )
            WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");

        DB::statement('DROP POLICY IF EXISTS document_shares_org_isolation ON document_shares');
        DB::statement("CREATE POLICY document_shares_org_isolation ON document_shares
            USING (document_id IN (
                SELECT id FROM documents WHERE organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            ))
            WITH CHECK (document_id IN (
                SELECT id FROM documents WHERE organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            ))");

        // data_sharing_requests: both requesting and target org may READ; only owning org may WRITE.
        DB::statement('DROP POLICY IF EXISTS data_sharing_requests_org_isolation ON data_sharing_requests');
        DB::statement('DROP POLICY IF EXISTS data_sharing_requests_isolation ON data_sharing_requests');
        DB::statement("CREATE POLICY data_sharing_requests_select_isolation ON data_sharing_requests
            FOR SELECT
            USING (
                organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                OR target_organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
            )");
        DB::statement("CREATE POLICY data_sharing_requests_write_isolation ON data_sharing_requests
            FOR ALL
            USING (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
            WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");

        DB::statement('DROP POLICY IF EXISTS audit_logs_org_isolation ON audit_logs');
        DB::statement('DROP POLICY IF EXISTS audit_logs_isolation ON audit_logs');
        DB::statement("CREATE POLICY audit_logs_isolation ON audit_logs
            USING (
                organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                OR NULLIF(current_setting('app.current_user_id', true), '')::bigint IN (
                    SELECT user_id FROM user_roles ur
                    JOIN roles r ON r.id = ur.role_id
                    WHERE r.key = 'platform_admin'
                )
            )
            WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");

        // Global catalogs readable only when a tenant context is present.
        foreach (['vaccines', 'species', 'breeds'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_global_read ON {$table}");
            DB::statement("CREATE POLICY {$table}_global_read ON {$table}
                USING (NULLIF(current_setting('app.current_organization_id', true), '') IS NOT NULL)");
        }

        // Append-only audit_logs: block UPDATE/DELETE at DB level.
        DB::statement("CREATE OR REPLACE FUNCTION prevent_audit_logs_mutation() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'audit_logs is append-only';
            END;
        $$ LANGUAGE plpgsql");
        DB::statement('DROP TRIGGER IF EXISTS audit_logs_append_only ON audit_logs');
        DB::statement('CREATE TRIGGER audit_logs_append_only BEFORE UPDATE OR DELETE ON audit_logs FOR EACH ROW EXECUTE FUNCTION prevent_audit_logs_mutation()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS audit_logs_append_only ON audit_logs');
        DB::statement('DROP FUNCTION IF EXISTS prevent_audit_logs_mutation()');
        // Policies are left as hardened (safe no-op rollback for behavior).
    }
};
