<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// TB-14 (ADR-0023): the owner edits HIS part of a pet's profile (display name, photo, owner notes, contact
// preferences) without any write right on `animals`. The animal row (name, microchip, species, breed, date of
// birth, clinical notes) stays the practice's record; the owner's choices live in this separate table, so the
// owner RLS policies below can be broad on THIS table and there is still no owner policy on `animals`.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animal_owner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); // practice of the owner
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete(); // owner who saved it last
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->string('display_name', 80)->nullable(); // the owner's own name for the pet; never replaces animals.name
            $table->text('owner_notes')->nullable();
            $table->jsonb('contact_preferences')->nullable(); // {channel, reminders}
            $table->string('photo_path', 255)->nullable(); // RE-ENCODED image on the private disk (EXIF dropped)
            $table->timestamp('photo_updated_at')->nullable();
            $table->timestamps();

            $table->unique('animal_id');
            $table->index(['organization_id', 'owner_id']);
        });

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        DB::statement('ALTER TABLE animal_owner_profiles ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE animal_owner_profiles FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY animal_owner_profiles_org_isolation ON animal_owner_profiles
            USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");

        // Owner policies: only rows of animals the context owner may see (his own or linked), written only
        // inside his own practice, and the row records who saved it. No DELETE: the profile is cleared, not dropped.
        $own = 'app_current_owner_id()';
        $ownOrg = 'app_current_owner_org_id()';
        $animals = '(SELECT app_current_owner_animal_ids())';

        DB::statement("CREATE POLICY animal_owner_profiles_owner_select ON animal_owner_profiles FOR SELECT
            USING (animal_id IN {$animals})");
        DB::statement("CREATE POLICY animal_owner_profiles_owner_insert ON animal_owner_profiles FOR INSERT
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg} AND animal_id IN {$animals})");
        DB::statement("CREATE POLICY animal_owner_profiles_owner_update ON animal_owner_profiles FOR UPDATE
            USING (animal_id IN {$animals})
            WITH CHECK (owner_id = {$own} AND organization_id = {$ownOrg} AND animal_id IN {$animals})");
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_owner_profiles');
    }
};
