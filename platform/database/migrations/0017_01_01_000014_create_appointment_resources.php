<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// VS-003 (003-integrated): rezervacije resursa termina sa DB exclusion constraintom.
// Jedan red = jedan resurs zauzet za jedan termin (buffered opseg).
// Parcijalni uslov is_active omogućava oslobađanje pri otkazivanju termina.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->enum('resource_type', ['practitioner', 'anesthesiologist', 'room']);
            $table->unsignedBigInteger('resource_id');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'resource_type', 'resource_id', 'starts_at']);
            $table->index(['appointment_id']);
        });

        // DB garancija da isti resurs ne može biti dva puta rezervisan u preklapajućem opsegu.
        DB::statement("
            ALTER TABLE appointment_resources
            ADD CONSTRAINT appointment_resources_no_overlap
            EXCLUDE USING gist (
                organization_id WITH =,
                resource_type WITH =,
                resource_id WITH =,
                tstzrange(starts_at, ends_at, '[)') WITH &&
            ) WHERE (is_active)
        ");

        DB::statement('ALTER TABLE appointment_resources ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE appointment_resources FORCE ROW LEVEL SECURITY');
        DB::statement("
            CREATE POLICY appointment_resources_org_isolation ON appointment_resources
            USING (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
            WITH CHECK (organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint)
        ");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS appointment_resources_org_isolation ON appointment_resources');
        DB::statement('ALTER TABLE appointment_resources DROP CONSTRAINT IF EXISTS appointment_resources_no_overlap');
        Schema::dropIfExists('appointment_resources');
    }
};
