<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Imenik veterinarskih ustanova u BiH: javni profili "nepreuzetih" ustanova, zahtjevi za preuzimanje
// i zahtjevi za ispravku/uklanjanje. Tabele su GLOBALNE (nemaju organization_id kolonu, ne ulaze u
// tenant-tables.php): javno se čitaju samo aktivni/preuzeti profili; sve ostalo i svako pisanje
// ide preko platform admina (app.is_platform_admin) ili sistemskog konteksta (BYPASSRLS).
return new class extends Migration
{
    private const PLATFORM = "COALESCE(current_setting('app.is_platform_admin', true), '') = 'on'";

    public function up(): void
    {
        Schema::create('directory_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('name', 200);
            $table->string('kind', 20); // ambulance, station, pharmacy, clinic
            $table->string('country_code', 2)->default('BA');
            $table->string('entity', 10)->nullable(); // FBiH, RS, BD
            $table->string('canton', 80)->nullable();
            $table->string('city', 120);
            $table->string('city_slug', 120);
            $table->string('address', 200)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('email', 200)->nullable();
            $table->string('website', 200)->nullable();
            $table->string('working_hours', 300)->nullable();
            $table->boolean('serves_pets')->default(false);
            $table->boolean('serves_livestock')->default(false);
            $table->boolean('has_emergency')->default(false);
            $table->boolean('open_weekends')->default(false);
            $table->boolean('field_visits')->default(false);
            $table->string('status', 12)->default('active'); // active, claimed, hidden, removed
            $table->foreignId('claimed_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'city_slug']);
            $table->index(['status', 'kind']);
        });
        DB::statement("ALTER TABLE directory_profiles ADD CONSTRAINT directory_profiles_kind_check CHECK (kind IN ('ambulance','station','pharmacy','clinic'))");
        DB::statement("ALTER TABLE directory_profiles ADD CONSTRAINT directory_profiles_status_check CHECK (status IN ('active','claimed','hidden','removed'))");

        Schema::create('directory_claim_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('directory_profile_id')->constrained('directory_profiles')->cascadeOnDelete();
            $table->string('status', 12)->default('pending'); // pending, code_sent, verified, approved, rejected
            $table->string('method', 10)->default('manual'); // code, manual
            $table->string('contact_name', 120);
            $table->string('contact_email', 200);
            $table->string('contact_phone', 60)->nullable();
            $table->text('message')->nullable();
            $table->string('code_hash', 100)->nullable();
            $table->timestamp('code_expires_at')->nullable();
            $table->unsignedSmallInteger('code_attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('decision_note', 300)->nullable();
            $table->foreignId('created_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('directory_profile_id');
        });
        DB::statement("ALTER TABLE directory_claim_requests ADD CONSTRAINT directory_claim_requests_status_check CHECK (status IN ('pending','code_sent','verified','approved','rejected'))");
        DB::statement("ALTER TABLE directory_claim_requests ADD CONSTRAINT directory_claim_requests_method_check CHECK (method IN ('code','manual'))");

        Schema::create('directory_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('directory_profile_id')->constrained('directory_profiles')->cascadeOnDelete();
            $table->string('kind', 12); // correction, removal
            $table->text('message');
            $table->string('contact_email', 200)->nullable();
            $table->string('status', 12)->default('open'); // open, applied, dismissed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('directory_profile_id');
        });
        DB::statement("ALTER TABLE directory_correction_requests ADD CONSTRAINT directory_correction_requests_kind_check CHECK (kind IN ('correction','removal'))");
        DB::statement("ALTER TABLE directory_correction_requests ADD CONSTRAINT directory_correction_requests_status_check CHECK (status IN ('open','applied','dismissed'))");

        $platform = self::PLATFORM;
        foreach (['directory_profiles', 'directory_claim_requests', 'directory_correction_requests'] as $t) {
            DB::statement("ALTER TABLE {$t} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$t} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$t}_platform_all ON {$t} FOR ALL USING ({$platform}) WITH CHECK ({$platform})");
        }
        // Javno čitanje samo aktivnih i preuzetih profila; skriveni/uklonjeni su nevidljivi svima osim platforme.
        DB::statement("CREATE POLICY directory_profiles_public_select ON directory_profiles FOR SELECT USING (status IN ('active','claimed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_correction_requests');
        Schema::dropIfExists('directory_claim_requests');
        Schema::dropIfExists('directory_profiles');
    }
};
