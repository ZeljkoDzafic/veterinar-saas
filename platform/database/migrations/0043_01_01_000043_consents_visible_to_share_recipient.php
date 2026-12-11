<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// E-03: a practice can see the ACTIVE, unexpired cross-clinic shares addressed to it, as rows of
// `consents` (animal, categories, expiry). SELECT only, additive to the org policy. The record
// itself is still read exclusively through SharedRecordReader, which re-checks the consent on
// every read and writes the audit trail in both practices.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP POLICY IF EXISTS consents_recipient_select ON consents');
        DB::statement("CREATE POLICY consents_recipient_select ON consents FOR SELECT USING (
            status = 'active'
            AND expires_at > now()
            AND metadata->>'kind' = 'cross_clinic_share'
            AND (granted_to->0->>'organization_id')::bigint = NULLIF(current_setting('app.current_organization_id', true), '')::bigint
        )");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS consents_recipient_select ON consents');
    }
};
