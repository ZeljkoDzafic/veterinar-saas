<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 006-tender-groups-warehouses: grupacija nad organizations.parent_id. Svaka jedinica (centrala,
// apoteka, ambulanta) ostaje ZASEBAN tenant (RLS po organization_id se ne mijenja); tip i veza
// roditelj-dijete samo opisuju grupaciju. Limite (1 centrala + do 5 apoteka + do 20 ambulanti)
// cuva OrganizationGroupService pod zakljucanim redom centrale: brojanje djece prelazi granicu
// tenanta pa ne moze u CHECK/trigger pod RLS-om. DB cuva ono sto se moze dokazati nad jednim redom.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            // standalone = samostalna organizacija (sve dosadasnje); ostalo cini grupaciju.
            $table->string('organization_type', 20)->default('standalone')->after('parent_id');
        });

        DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_organization_type_check
            CHECK (organization_type IN ('standalone', 'headquarters', 'pharmacy', 'clinic'))");
        // Centrala je korijen grupacije, a apoteka/ambulanta mora imati roditelja. 'standalone' ostaje
        // bez ogranicenja jer postojeci redovi mogu imati parent_id iz ranijeg (netipiziranog) modela.
        DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_group_shape_check
            CHECK (
                (organization_type = 'headquarters' AND parent_id IS NULL)
                OR (organization_type IN ('pharmacy', 'clinic') AND parent_id IS NOT NULL)
                OR organization_type = 'standalone'
            )");
        DB::statement('ALTER TABLE organizations ADD CONSTRAINT organizations_not_own_parent_check CHECK (parent_id IS NULL OR parent_id <> id)');

        Schema::table('organizations', function (Blueprint $table) {
            $table->index(['parent_id', 'organization_type']);
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropIndex(['parent_id', 'organization_type']);
        });
        DB::statement('ALTER TABLE organizations DROP CONSTRAINT IF EXISTS organizations_not_own_parent_check');
        DB::statement('ALTER TABLE organizations DROP CONSTRAINT IF EXISTS organizations_group_shape_check');
        DB::statement('ALTER TABLE organizations DROP CONSTRAINT IF EXISTS organizations_organization_type_check');
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('organization_type');
        });
    }
};
