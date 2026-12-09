<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 05 "Klijent/Pacijent (owners, animals, identities)"
return new class extends Migration
{
    public function up(): void
    {
        // owners
        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('postal_code')->nullable();
            $table->decimal('latitude', 10, 7)->nullable(); // transient, not stored permanently
            $table->decimal('longitude', 10, 7)->nullable(); // transient
            $table->date('geocode_expires_at')->nullable(); // for transient coords
            $table->enum('geocode_status', ['pending','geocoded','failed','manual'])->default('pending');
            $table->string('tax_id')->nullable(); // JMBG/OIB/PIB
            $table->json('preferences')->nullable(); // language, notification channels
            $table->string('preferred_language', 10)->default('bs');
            $table->boolean('marketing_opt_in')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
            $table->index(['organization_id', 'email']);
            $table->index(['organization_id', 'phone']);
            $table->index(['organization_id', 'tax_id']);
            $table->foreign('country_code')->references('code')->on('countries')->nullOnDelete();
        });

        // owner_locales
        Schema::create('owner_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->unique(['owner_id', 'locale']);
        });

        // animals
        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->foreignId('breed_id')->nullable()->constrained('breeds')->nullOnDelete();
            $table->string('name');
            $table->string('microchip')->nullable()->unique();
            $table->string('passport_number')->nullable();
            $table->enum('sex', ['male','female','neutered_male','spayed_female','unknown']);
            $table->date('date_of_birth')->nullable();
            $table->date('date_of_death')->nullable();
            $table->enum('status', ['active','inactive','deceased','transferred'])->default('active');
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->date('weight_date')->nullable();
            $table->string('color')->nullable();
            $table->json('markings')->nullable();
            $table->json('photos')->nullable();
            $table->json('vital_ranges_override')->nullable();
            $table->boolean('is_sterilized')->default(false);
            $table->date('sterilized_at')->nullable();
            $table->json('medical_alerts')->nullable(); // allergies, conditions
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'owner_id', 'status']);
            $table->index(['organization_id', 'species_id', 'status']);
            $table->index('microchip');
            $table->index('passport_number');
        });

        // animal_locales
        Schema::create('animal_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->unique(['animal_id', 'locale']);
        });

        // animal_identities (external IDs: microchip, passport, registry)
        Schema::create('animal_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->string('identity_type'); // 'microchip', 'passport', 'registry', 'tattoo', 'ring'
            $table->string('identity_value');
            $table->string('issuing_authority')->nullable();
            $table->string('country_code', 2)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->enum('verification_status', ['pending','verified','rejected'])->default('pending');
            $table->json('verification_data')->nullable();
            $table->timestamps();

            $table->unique(['identity_type', 'identity_value']);
            $table->index(['animal_id', 'identity_type']);
            $table->foreign('country_code')->references('code')->on('countries')->nullOnDelete();
        });

        // owner_animal (many-to-many for co-ownership)
        Schema::create('owner_animal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->json('permissions')->nullable(); // can_book, can_view_records, can_consent
            $table->timestamp('linked_at')->useCurrent();
            $table->unique(['owner_id', 'animal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_animal');
        Schema::dropIfExists('animal_identities');
        Schema::dropIfExists('animal_locales');
        Schema::dropIfExists('animals');
        Schema::dropIfExists('owner_locales');
        Schema::dropIfExists('owners');
    }
};