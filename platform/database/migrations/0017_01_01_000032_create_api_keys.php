<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// API ključevi po ambulanti (port iz dental-saas PX-43). Tajna se prikazuje JEDNOM; u bazi je samo
// SHA-256 (tajna ima 256 bita entropije, spora funkcija nije potrebna) i prefiks za prepoznavanje.
// Ključ nosi organization_id u formatu (`mvk.<org>.<id>.<tajna>`) da se kontekst ambulante postavi
// prije pretrage reda koji je pod RLS-om.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('prefix', 8);
            $table->char('key_hash', 64);
            $table->json('scopes');
            $table->unsignedSmallInteger('rate_limit_per_minute')->default(60);
            $table->timestamp('expires_at');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rotated_from_id')->nullable()->constrained('api_keys')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'revoked_at']);
        });

        DB::statement('ALTER TABLE api_keys ADD CONSTRAINT api_keys_rate_limit_check CHECK (rate_limit_per_minute BETWEEN 1 AND 600)');

        DB::statement('ALTER TABLE api_keys ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE api_keys FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS api_keys_org_isolation ON api_keys');
        DB::statement("CREATE POLICY api_keys_org_isolation ON api_keys
            USING (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
            WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)");
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};
