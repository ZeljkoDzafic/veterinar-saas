<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// db/schema.sql sekcija 13 "Audit & RLS (audit_logs, indeksi, RLS policy)"
return new class extends Migration
{
    public function up(): void
    {
        // audit_logs (append-only, tamper-evident)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event_type'); // created, updated, deleted, signed, consent_granted, etc.
            $table->string('entity_type'); // model class
            $table->unsignedBigInteger('entity_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->string('correlation_id')->nullable(); // for tracing related events
            $table->string('session_id')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            // No updated_at - append only

            $table->index(['organization_id', 'occurred_at']);
            $table->index(['entity_type', 'entity_id', 'occurred_at']);
            $table->index(['user_id', 'occurred_at']);
            $table->index('correlation_id');
            $table->index('event_type');
        });

        // Add composite indexes for common query patterns
        // appointments (has soft deletes)
        DB::statement("CREATE INDEX idx_appointments_org_practitioner_time ON appointments (organization_id, practitioner_id, starts_at) WHERE deleted_at IS NULL");
        DB::statement("CREATE INDEX idx_appointments_org_room_time ON appointments (organization_id, room_id, starts_at) WHERE deleted_at IS NULL");
        DB::statement("CREATE INDEX idx_appointments_org_animal_time ON appointments (organization_id, animal_id, starts_at) WHERE deleted_at IS NULL");

        // clinical_records (no soft deletes)
        DB::statement("CREATE INDEX idx_clinical_records_org_animal_type ON clinical_records (organization_id, animal_id, record_type)");
        DB::statement("CREATE INDEX idx_clinical_records_org_encounter_type ON clinical_records (encounter_id, record_type)");

        // medications (has soft deletes)
        DB::statement("CREATE INDEX idx_medications_org_animal_status ON medications (organization_id, animal_id, status) WHERE deleted_at IS NULL");

        // vaccinations (has soft deletes)
        DB::statement("CREATE INDEX idx_vaccinations_org_animal_date ON vaccinations (organization_id, animal_id, administered_at) WHERE deleted_at IS NULL");
        DB::statement("CREATE INDEX idx_vaccinations_org_batch ON vaccinations (organization_id, batch_id) WHERE deleted_at IS NULL");

        // inventory (no soft deletes)
        DB::statement("CREATE INDEX idx_inventory_movements_org_item_time ON inventory_movements (organization_id, inventory_item_id, occurred_at)");
        DB::statement("CREATE INDEX idx_inventory_movements_org_batch_time ON inventory_movements (organization_id, batch_id, occurred_at)");

        // invoices (need to check if has soft deletes)
        DB::statement("CREATE INDEX idx_invoices_org_owner_status_date ON invoices (organization_id, owner_id, status, issue_date)");

        // audit_logs partitioning hint (pg_partman would handle actual partitioning)
        DB::statement("COMMENT ON TABLE audit_logs IS 'Append-only audit log. Partition by occurred_at month via pg_partman in production.'");

        // Enable Row Level Security on all tenant-scoped tables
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
        ];

        foreach ($tenantTables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        }

        // RLS Policies - using current_setting('app.current_organization_id') for tenant isolation
        // organizations: users see their own orgs
        DB::statement("
            CREATE POLICY org_isolation ON organizations
            USING (id = current_setting('app.current_organization_id')::bigint
                OR current_setting('app.current_user_id')::bigint IN (
                    SELECT user_id FROM user_organizations WHERE organization_id = organizations.id
                ))
        ");

        // users: users see users in their orgs
        DB::statement("
            CREATE POLICY user_org_isolation ON users
            USING (id = current_setting('app.current_user_id')::bigint
                OR EXISTS (
                    SELECT 1 FROM user_organizations uo
                    WHERE uo.user_id = users.id
                    AND uo.organization_id = current_setting('app.current_organization_id')::bigint
                ))
        ");

        // Generic policy for tables with organization_id
        $orgTables = [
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
            'audit_logs',
        ];

        foreach ($orgTables as $table) {
            DB::statement("
                CREATE POLICY {$table}_org_isolation ON {$table}
                USING (organization_id = current_setting('app.current_organization_id')::bigint)
            ");
        }

        // Special: user_organizations - users see their own memberships
        DB::statement("
            CREATE POLICY user_organizations_isolation ON user_organizations
            USING (user_id = current_setting('app.current_user_id')::bigint
                OR organization_id = current_setting('app.current_organization_id')::bigint)
        ");

        // Special: user_roles - users see roles in their orgs
        DB::statement("
            CREATE POLICY user_roles_isolation ON user_roles
            USING (user_id = current_setting('app.current_user_id')::bigint
                OR organization_id = current_setting('app.current_organization_id')::bigint)
        ");

        // Special: owner_animal - owners see their animals, org sees all
        DB::statement("
            CREATE POLICY owner_animal_isolation ON owner_animal
            USING (owner_id IN (
                SELECT id FROM owners WHERE organization_id = current_setting('app.current_organization_id')::bigint
            ))
        ");

        // Special: animal_identities - accessed through animal's organization
        DB::statement("
            CREATE POLICY animal_identities_org_isolation ON animal_identities
            USING (animal_id IN (
                SELECT id FROM animals WHERE organization_id = current_setting('app.current_organization_id')::bigint
            ))
        ");

        // Special: global catalogs (vaccines, species, breeds) - visible to all authenticated orgs
        $globalCatalogs = ['vaccines', 'species', 'breeds'];
        foreach ($globalCatalogs as $table) {
            DB::statement("
                CREATE POLICY {$table}_global_read ON {$table}
                USING (current_setting('app.current_organization_id', true) IS NOT NULL)
            ");
        }

        // Special: notification_templates - nullable org_id, global templates visible to all
        DB::statement("
            CREATE POLICY notification_templates_org_isolation ON notification_templates
            USING (organization_id = current_setting('app.current_organization_id')::bigint
                OR organization_id IS NULL)
        ");

        // Special: document_shares - accessed through document's organization
        DB::statement("
            CREATE POLICY document_shares_org_isolation ON document_shares
            USING (document_id IN (
                SELECT id FROM documents WHERE organization_id = current_setting('app.current_organization_id')::bigint
            ))
        ");

        // Special: data_sharing_requests - both requesting and target orgs
        DB::statement("
            CREATE POLICY data_sharing_requests_isolation ON data_sharing_requests
            USING (organization_id = current_setting('app.current_organization_id')::bigint
                OR target_organization_id = current_setting('app.current_organization_id')::bigint)
        ");

        // Special: audit_logs - org sees their logs, platform admins see all
        DB::statement("
            CREATE POLICY audit_logs_isolation ON audit_logs
            USING (organization_id = current_setting('app.current_organization_id')::bigint
                OR current_setting('app.current_user_id')::bigint IN (
                    SELECT user_id FROM user_roles ur
                    JOIN roles r ON r.id = ur.role_id
                    WHERE r.key = 'platform_admin'
                ))
        ");
    }

    public function down(): void
    {
        // Drop policies (IF EXISTS not supported for policies in all PG versions, ignore errors)
        $tables = [
            'organizations', 'users', 'user_organizations', 'user_roles', 'owner_animal',
            'data_sharing_requests', 'audit_logs',
        ];

        foreach ($tables as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_isolation ON {$table}");
            DB::statement("DROP POLICY IF EXISTS {$table}_org_isolation ON {$table}");
        }

        $orgTables = [
            'practitioners', 'rooms', 'schedules', 'absences', 'emergency_duty_shifts',
            'services', 'service_pricing',
            'owners', 'animals', 'animal_identities',
            'encounters', 'clinical_records', 'medications', 'vital_signs', 'lab_results',
            'anesthesia_records', 'surgery_records', 'hospitalization_records',
            'vaccines', 'vaccinations', 'vaccination_reminders', 'deworming', 'vaccination_certificates',
            'appointments', 'recurrence_rules', 'waitlist', 'emergency_cases', 'emergency_routing_log',
            'consents',
            'directory_listings', 'marketplace_items', 'reviews',
            'invoices', 'payments', 'fiscalization_log',
            'inventory_items', 'inventory_batches', 'inventory_movements', 'inventory_suppliers',
            'notification_templates', 'notifications', 'documents', 'document_shares',
            'audit_logs',
        ];

        foreach ($orgTables as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_org_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        // Drop indexes
        DB::statement("DROP INDEX IF EXISTS idx_appointments_org_practitioner_time");
        DB::statement("DROP INDEX IF EXISTS idx_appointments_org_room_time");
        DB::statement("DROP INDEX IF EXISTS idx_appointments_org_animal_time");
        DB::statement("DROP INDEX IF EXISTS idx_clinical_records_org_animal_type");
        DB::statement("DROP INDEX IF EXISTS idx_clinical_records_org_encounter_type");
        DB::statement("DROP INDEX IF EXISTS idx_medications_org_animal_status");
        DB::statement("DROP INDEX IF EXISTS idx_vaccinations_org_animal_date");
        DB::statement("DROP INDEX IF EXISTS idx_vaccinations_org_batch");
        DB::statement("DROP INDEX IF EXISTS idx_inventory_movements_org_item_time");
        DB::statement("DROP INDEX IF EXISTS idx_inventory_movements_org_batch_time");
        DB::statement("DROP INDEX IF EXISTS idx_invoices_org_owner_status_date");

        Schema::dropIfExists('audit_logs');
    }
};