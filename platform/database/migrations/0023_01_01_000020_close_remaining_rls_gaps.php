<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// VS-001 follow-up: close remaining RLS gaps found during verification.
// - review_helpful_votes had RLS enabled but no policy (fail-closed for app role, but implicit).
// - roles is a global/system catalog (no organization_id) and needs an explicit read policy.
// - remove duplicate/conflicting legacy policies left by 0016 generic loop.
return new class extends Migration
{
    public function up(): void
    {
        // review_helpful_votes: tenant access follows the parent review's organization.
        if ($this->tableExists('review_helpful_votes')) {
            DB::statement('ALTER TABLE review_helpful_votes ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE review_helpful_votes FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS review_helpful_votes_org_isolation ON review_helpful_votes');
            DB::statement("CREATE POLICY review_helpful_votes_org_isolation ON review_helpful_votes
                USING (
                    EXISTS (
                        SELECT 1
                        FROM reviews r
                        WHERE r.id = review_helpful_votes.review_id
                          AND r.organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1
                        FROM reviews r
                        WHERE r.id = review_helpful_votes.review_id
                          AND r.organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                    )
                )");
        }

        // roles: global catalog, readable when tenant context is present (same posture as species/breeds/vaccines).
        if ($this->tableExists('roles')) {
            DB::statement('ALTER TABLE roles ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE roles FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS roles_global_read ON roles');
            DB::statement("CREATE POLICY roles_global_read ON roles
                USING (NULLIF(current_setting('app.current_organization_id', true), '') IS NOT NULL)");
        }

        // outbox_events: tenant-scoped events visible to tenant; global (null org) visible only when no tenant context leakage exists.
        if ($this->tableExists('outbox_events')) {
            DB::statement('ALTER TABLE outbox_events ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE outbox_events FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS outbox_events_org_isolation ON outbox_events');
            DB::statement("CREATE POLICY outbox_events_org_isolation ON outbox_events
                USING (
                    organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                    OR (
                        organization_id IS NULL
                        AND NULLIF(current_setting('app.current_organization_id', true), '') IS NULL
                    )
                )
                WITH CHECK (
                    organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
                    OR (
                        organization_id IS NULL
                        AND NULLIF(current_setting('app.current_organization_id', true), '') IS NULL
                    )
                )");
        }

        // Remove legacy duplicate policy created by 0016 generic loop (0018 created the hardened replacement).
        DB::statement('DROP POLICY IF EXISTS audit_logs_org_isolation ON audit_logs');

        // data_sharing_requests: keep cross-org READ, restrict WRITE to owning org.
        DB::statement('DROP POLICY IF EXISTS data_sharing_requests_isolation ON data_sharing_requests');
        DB::statement('DROP POLICY IF EXISTS data_sharing_requests_select_isolation ON data_sharing_requests');
        DB::statement('DROP POLICY IF EXISTS data_sharing_requests_write_isolation ON data_sharing_requests');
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
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS review_helpful_votes_org_isolation ON review_helpful_votes');
        DB::statement('DROP POLICY IF EXISTS roles_global_read ON roles');
    }

    private function tableExists(string $table): bool
    {
        $row = DB::selectOne('SELECT to_regclass(?) as name', ["public.{$table}"]);

        return $row && $row->name !== null;
    }
};
