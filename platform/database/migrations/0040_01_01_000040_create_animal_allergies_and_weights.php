<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// D-04: structured allergies and a weight history per animal (the animal row keeps the latest weight).
// Both tables are tenant tables under RLS; the owner portal may read the rows of its own animals
// (additive SELECT policy from app_current_owner_animal_ids(), migration 0031) and nothing else.
return new class extends Migration
{
    private const ORG = "organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint";

    public function up(): void
    {
        Schema::create('animal_allergies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->string('allergen', 150);
            $table->string('reaction', 255)->nullable();
            $table->string('severity', 16)->default('moderate');
            $table->date('noted_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'animal_id']);
        });
        DB::statement("ALTER TABLE animal_allergies ADD CONSTRAINT animal_allergies_severity_check CHECK (severity IN ('mild', 'moderate', 'severe'))");

        Schema::create('animal_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->decimal('weight_kg', 6, 2);
            $table->date('measured_at');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'animal_id', 'measured_at']);
        });
        DB::statement('ALTER TABLE animal_weights ADD CONSTRAINT animal_weights_positive_check CHECK (weight_kg > 0 AND weight_kg < 10000)');

        foreach (['animal_allergies', 'animal_weights'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("DROP POLICY IF EXISTS {$table}_org_isolation ON {$table}");
            DB::statement('CREATE POLICY '.$table.'_org_isolation ON '.$table.' USING ('.self::ORG.') WITH CHECK ('.self::ORG.')');
            DB::statement("DROP POLICY IF EXISTS {$table}_owner_select ON {$table}");
            DB::statement("CREATE POLICY {$table}_owner_select ON {$table} FOR SELECT USING (animal_id IN (SELECT app_current_owner_animal_ids()))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_weights');
        Schema::dropIfExists('animal_allergies');
    }
};
