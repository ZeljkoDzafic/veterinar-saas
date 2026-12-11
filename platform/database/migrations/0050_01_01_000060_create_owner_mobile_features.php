<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 006-tender-ai-portal-booking: mobilne backend stavke vlasnika (omiljeno, prijava izgubljenog
// ljubimca, javni QR profil ljubimca) i promo baneri ambulante. Sve tenant tabele: FORCE RLS +
// fail-closed politika po ambulanti. `organization_id` je UVIJEK ambulanta vlasnika (portal token je
// vezan za jednu ambulantu), pa vlasnicke politike porede sa app_current_owner_org_id(). Javno citanje
// (lost-pets, pet-profiles) ide iskljucivo kroz SystemContext sa eksplicitnom allow-listom polja.
return new class extends Migration
{
    private const TENANT_TABLES = ['owner_favorites', 'lost_pet_reports', 'animal_public_profiles', 'promo_banners'];

    public function up(): void
    {
        Schema::create('owner_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); // ambulanta vlasnika
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('target_organization_id')->constrained('organizations')->cascadeOnDelete(); // omiljena ambulanta
            $table->foreignId('practitioner_id')->nullable()->constrained('practitioners')->cascadeOnDelete(); // null = ambulanta
            $table->timestamps();

            $table->index(['organization_id', 'owner_id']);
        });
        DB::statement('CREATE UNIQUE INDEX owner_favorites_practice_unique ON owner_favorites (owner_id, target_organization_id) WHERE practitioner_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX owner_favorites_practitioner_unique ON owner_favorites (owner_id, practitioner_id) WHERE practitioner_id IS NOT NULL');

        Schema::create('lost_pet_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->uuid('public_id')->unique(); // javni identifikator prijave (nije redni ID)
            $table->enum('status', ['active', 'found', 'closed'])->default('active');
            $table->string('last_seen_area', 160)->nullable(); // opisno podrucje (kvart/grad), nikad koordinate
            $table->timestamp('last_seen_at')->nullable();
            $table->text('description')->nullable(); // javni opis; lični identifikatori se uklanjaju pri upisu
            $table->boolean('show_animal_name')->default(false); // opt-in vlasnika
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'owner_id', 'status']);
            $table->index(['status', 'created_at']);
        });
        DB::statement("CREATE UNIQUE INDEX lost_pet_reports_one_active_unique ON lost_pet_reports (animal_id) WHERE status = 'active'");

        Schema::create('animal_public_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique(); // pretraga po SHA-256; sirovi token se nikad ne trazi u bazi
            $table->text('token'); // sifrovan (cast), da vlasnik moze ponovo prikazati QR; nikad u audit ni log
            $table->boolean('is_enabled')->default(true);
            $table->boolean('show_name')->default(false);   // opt-in
            $table->boolean('show_microchip')->default(false); // opt-in
            $table->timestamp('rotated_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();

            $table->unique('animal_id');
            $table->index(['organization_id', 'owner_id']);
        });

        Schema::create('promo_banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->string('link_url', 500)->nullable();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'is_active', 'sort_order']);
        });

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        foreach (self::TENANT_TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_org_isolation ON {$table}
                USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");
        }

        // Vlasnicke politike (aditivne, vide samo redove vlastitog vlasnika; upis samo vlastitih redova
        // u vlastitoj ambulanti, a za ljubimca samo onog koji je vlasnikov).
        $own = 'app_current_owner_id()';
        $ownOrg = 'app_current_owner_org_id()';
        $animals = '(SELECT app_current_owner_animal_ids())';

        DB::statement("CREATE POLICY owner_favorites_owner_select ON owner_favorites FOR SELECT USING (owner_id = {$own})");
        DB::statement("CREATE POLICY owner_favorites_owner_insert ON owner_favorites FOR INSERT
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg})");
        DB::statement("CREATE POLICY owner_favorites_owner_delete ON owner_favorites FOR DELETE USING (owner_id = {$own})");

        DB::statement("CREATE POLICY lost_pet_reports_owner_select ON lost_pet_reports FOR SELECT USING (owner_id = {$own})");
        DB::statement("CREATE POLICY lost_pet_reports_owner_insert ON lost_pet_reports FOR INSERT
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg} AND animal_id IN {$animals})");
        DB::statement("CREATE POLICY lost_pet_reports_owner_update ON lost_pet_reports FOR UPDATE
            USING (owner_id = {$own})
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg} AND animal_id IN {$animals})");

        DB::statement("CREATE POLICY animal_public_profiles_owner_select ON animal_public_profiles FOR SELECT USING (owner_id = {$own})");
        DB::statement("CREATE POLICY animal_public_profiles_owner_insert ON animal_public_profiles FOR INSERT
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg} AND animal_id IN {$animals})");
        DB::statement("CREATE POLICY animal_public_profiles_owner_update ON animal_public_profiles FOR UPDATE
            USING (owner_id = {$own})
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg} AND animal_id IN {$animals})");

        // Baneri: vlasnik cita samo AKTIVNE baner(e) vlastite ambulante, nikad ne pise.
        DB::statement("CREATE POLICY promo_banners_owner_select ON promo_banners FOR SELECT
            USING (organization_id = {$ownOrg} AND is_active
                AND (starts_at IS NULL OR starts_at <= now()) AND (ends_at IS NULL OR ends_at > now()))");
    }

    public function down(): void
    {
        foreach (array_reverse(self::TENANT_TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
