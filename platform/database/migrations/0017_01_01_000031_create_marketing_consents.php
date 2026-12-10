<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Marketinški pristanak vlasnika prema jednoj ambulanti (port iz dental-saas PX-13/PX-32).
//
// `consents` (purpose = 'marketing') je za dijeljenje kartona i nije pravni osnov za marketing;
// ovo je zasebna tabela po namjeni. Opoziv postavlja revoked_at, red se ne briše (dokaz da je
// pristanak postojao i kada je povučen). notice_version bilježi tekst koji je vlasnik prihvatio.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('purpose', 32); // birthday_greeting | recall
            $table->string('source', 32); // owner_portal | in_practice | unsubscribe_link
            $table->string('notice_version', 32);
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_source', 32)->nullable();
            $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'purpose', 'revoked_at']);
        });

        DB::statement("ALTER TABLE marketing_consents ADD CONSTRAINT marketing_consents_purpose_check CHECK (purpose IN ('birthday_greeting', 'recall'))");
        DB::statement("ALTER TABLE marketing_consents ADD CONSTRAINT marketing_consents_source_check CHECK (source IN ('owner_portal', 'in_practice', 'unsubscribe_link'))");
        DB::statement('CREATE UNIQUE INDEX marketing_consents_active_idx ON marketing_consents (organization_id, owner_id, purpose) WHERE revoked_at IS NULL');

        DB::statement('ALTER TABLE marketing_consents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE marketing_consents FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS marketing_consents_org_isolation ON marketing_consents');
        DB::statement("CREATE POLICY marketing_consents_org_isolation ON marketing_consents
            USING (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
            WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_consents');
    }
};
