<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Found by the B-04 suite: the single FOR ALL policy let a tenant UPDATE a shared (NULL org)
// template and re-assign it to itself (USING admits the NULL row, WITH CHECK only looks at the
// NEW row). Shared templates are now read-only for tenants; writes touch only own rows.
return new class extends Migration
{
    public function up(): void
    {
        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";

        DB::statement('DROP POLICY IF EXISTS notification_templates_org_isolation ON notification_templates');
        DB::statement('DROP POLICY IF EXISTS notification_templates_select ON notification_templates');
        DB::statement('DROP POLICY IF EXISTS notification_templates_write ON notification_templates');
        DB::statement("CREATE POLICY notification_templates_select ON notification_templates FOR SELECT
            USING (organization_id = {$org} OR organization_id IS NULL)");
        DB::statement("CREATE POLICY notification_templates_write ON notification_templates FOR ALL
            USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");
    }

    public function down(): void
    {
        // no-op: stronger policy is retained
    }
};
