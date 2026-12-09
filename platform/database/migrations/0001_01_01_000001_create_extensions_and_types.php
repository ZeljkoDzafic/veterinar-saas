<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// db/schema.sql sekcija 01 "Ekstenzije i tipovi"
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pgcrypto');
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');
        DB::statement('CREATE EXTENSION IF NOT EXISTS cube');
        DB::statement('CREATE EXTENSION IF NOT EXISTS earthdistance');
        DB::statement('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');

        DB::statement("
            CREATE TYPE appointment_status AS ENUM
              ('requested','held','confirmed','checked_in','in_progress','completed','cancelled','no_show')
        ");
        DB::statement("CREATE TYPE consent_status AS ENUM ('active','revoked','expired')");
        DB::statement("
            CREATE TYPE clinical_record_status AS ENUM
              ('draft','signed','corrected','entered_in_error')
        ");
        DB::statement("
            CREATE TYPE encounter_type AS ENUM
              ('consultation','vaccination','surgery','emergency','hospitalization','recheck','telemedicine','euthanasia')
        ");
        DB::statement("
            CREATE TYPE service_type AS ENUM
              ('consultation','vaccination','surgery','hospitalization','emergency','imaging','dental','lab','telemedicine','euthanasia')
        ");
        DB::statement("
            CREATE TYPE booking_mode AS ENUM
              ('direct','indirect','staff_only','emergency','surgery','hospitalization')
        ");
        DB::statement("
            CREATE TYPE provider_role AS ENUM
              ('vet','vet_technician','surgeon','anesthesiologist','specialist','reception','manager')
        ");
        DB::statement("
            CREATE TYPE room_type AS ENUM
              ('exam','surgery','hospitalization','imaging','lab','treatment','isolation','recovery','dental','ultrasound','endoscopy')
        ");
        DB::statement("
            CREATE TYPE inventory_item_type AS ENUM
              ('medication','vaccine','consumable','controlled_substance','diet','other')
        ");
        DB::statement("
            CREATE TYPE inventory_movement_type AS ENUM
              ('receipt','dispense','administration','waste','adjustment','transfer','return')
        ");
        DB::statement("
            CREATE TYPE species_category AS ENUM
              ('companion','equine','livestock','exotic','wildlife')
        ");
        DB::statement("
            CREATE TYPE animal_sex AS ENUM
              ('male','female','neutered_male','spayed_female','unknown')
        ");
        DB::statement("
            CREATE TYPE animal_status AS ENUM
              ('active','inactive','deceased','transferred')
        ");
        DB::statement("
            CREATE TYPE vaccination_route AS ENUM
              ('SC','IM','IN','ORAL')
        ");
        DB::statement("
            CREATE TYPE medication_route AS ENUM
              ('PO','SC','IM','IV','TOP')
        ");
        DB::statement("
            CREATE TYPE medication_status AS ENUM
              ('active','completed','stopped')
        ");
        DB::statement("
            CREATE TYPE clinical_status AS ENUM
              ('active','resolved','remission')
        ");
        DB::statement("
            CREATE TYPE verification_status AS ENUM
              ('pending','verified','rejected')
        ");
        DB::statement("
            CREATE TYPE license_status AS ENUM
              ('pending','verified','rejected','expired','suspended')
        ");
        DB::statement("
            CREATE TYPE proficiency_level AS ENUM
              ('native','fluent','professional','basic')
        ");
        DB::statement("
            CREATE TYPE geocode_status AS ENUM
              ('pending','geocoded','failed','manual')
        ");
        DB::statement("
            CREATE TYPE organization_status AS ENUM
              ('pending','active','suspended','closed')
        ");
        DB::statement("
            CREATE TYPE emergency_duty_type AS ENUM
              ('day','night','weekend','holiday','24h')
        ");
        DB::statement("
            CREATE TYPE absence_type AS ENUM
              ('vacation','sick','education','other')
        ");
        DB::statement("
            CREATE TYPE absence_visibility AS ENUM
              ('full','busy_mask_only')
        ");
        DB::statement("
            CREATE TYPE consent_purpose AS ENUM
              ('clinical_record','vaccinations','medications','lab_results','billing','marketing')
        ");
        DB::statement("
            CREATE TYPE triage_urgency AS ENUM
              ('emergency','urgent','soon','routine')
        ");
    }

    public function down(): void
    {
        DB::statement('DROP TYPE IF EXISTS triage_urgency');
        DB::statement('DROP TYPE IF EXISTS consent_purpose');
        DB::statement('DROP TYPE IF EXISTS absence_visibility');
        DB::statement('DROP TYPE IF EXISTS absence_type');
        DB::statement('DROP TYPE IF EXISTS emergency_duty_type');
        DB::statement('DROP TYPE IF EXISTS organization_status');
        DB::statement('DROP TYPE IF EXISTS geocode_status');
        DB::statement('DROP TYPE IF EXISTS license_status');
        DB::statement('DROP TYPE IF EXISTS verification_status');
        DB::statement('DROP TYPE IF EXISTS clinical_status');
        DB::statement('DROP TYPE IF EXISTS medication_status');
        DB::statement('DROP TYPE IF EXISTS medication_route');
        DB::statement('DROP TYPE IF EXISTS vaccination_route');
        DB::statement('DROP TYPE IF EXISTS animal_status');
        DB::statement('DROP TYPE IF EXISTS animal_sex');
        DB::statement('DROP TYPE IF EXISTS species_category');
        DB::statement('DROP TYPE IF EXISTS inventory_movement_type');
        DB::statement('DROP TYPE IF EXISTS inventory_item_type');
        DB::statement('DROP TYPE IF EXISTS room_type');
        DB::statement('DROP TYPE IF EXISTS provider_role');
        DB::statement('DROP TYPE IF EXISTS booking_mode');
        DB::statement('DROP TYPE IF EXISTS service_type');
        DB::statement('DROP TYPE IF EXISTS encounter_type');
        DB::statement('DROP TYPE IF EXISTS clinical_record_status');
        DB::statement('DROP TYPE IF EXISTS consent_status');
        DB::statement('DROP TYPE IF EXISTS appointment_status');

        DB::statement('DROP EXTENSION IF EXISTS "uuid-ossp"');
        DB::statement('DROP EXTENSION IF EXISTS earthdistance');
        DB::statement('DROP EXTENSION IF EXISTS cube');
        DB::statement('DROP EXTENSION IF EXISTS citext');
        DB::statement('DROP EXTENSION IF EXISTS btree_gist');
        DB::statement('DROP EXTENSION IF EXISTS pgcrypto');
    }
};