<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 04 "Resursi (services, service_resources, pricing)"
return new class extends Migration
{
    public function up(): void
    {
        // services
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50)->nullable(); // internal code
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['consultation','vaccination','surgery','hospitalization','emergency','imaging','dental','lab','telemedicine','euthanasia']);
            $table->enum('booking_mode', ['direct','indirect','staff_only','emergency','surgery','hospitalization'])->default('indirect');
            $table->integer('duration_minutes')->default(15);
            $table->integer('buffer_before_minutes')->default(5);
            $table->integer('buffer_after_minutes')->default(5);
            $table->json('required_resources')->nullable(); // [{resource_type: 'room', resource_id: 1, role: 'surgery'}, ...]
            $table->json('required_practitioner_roles')->nullable(); // ['surgeon', 'anesthesiologist']
            $table->json('allowed_species')->nullable(); // ['CANINE', 'FELINE']
            $table->json('contraindicated_conditions')->nullable();
            $table->boolean('requires_consent')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_emergency')->default(false);
            $table->boolean('is_surgery')->default(false);
            $table->boolean('is_hospitalization')->default(false);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'type', 'is_active']);
            $table->index(['organization_id', 'is_emergency']);
            $table->index(['organization_id', 'is_surgery']);
        });

        // service_locales
        Schema::create('service_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->unique(['service_id', 'locale']);
        });

        // service_resources (link services to rooms/practitioners)
        Schema::create('service_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('resource_type'); // 'room' | 'practitioner'
            $table->unsignedBigInteger('resource_id');
            $table->string('role')->nullable(); // 'surgery', 'anesthesia', 'primary', 'assistant'
            $table->boolean('is_required')->default(true);
            $table->integer('quantity')->default(1);
            $table->timestamps();

            $table->index(['service_id', 'resource_type']);
        });

        // service_pricing
        Schema::create('service_pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_price', 12, 2);
            $table->string('currency', 3)->default('BAM');
            $table->decimal('vat_rate', 5, 2)->default(17.00); // BIH VAT
            $table->json('price_modifiers')->nullable(); // species, weight, age, time multipliers
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['service_id', 'effective_from', 'effective_until']);
            $table->unique(['service_id', 'organization_id', 'effective_from'], 'service_pricing_unique');
        });

        // species
        Schema::create('species', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // CANINE, FELINE, EQUINE, BOVINE, etc.
            $table->enum('category', ['companion','equine','livestock','exotic','wildlife']);
            $table->json('name')->nullable(); // {bs: 'Pas', sr: 'Пас', en: 'Dog'}
            $table->json('vital_ranges')->nullable(); // {temp_min: 37.5, temp_max: 39.2, hr_min: 60, hr_max: 140, ...}
            $table->json('vaccination_protocols')->nullable(); // references to config/vaccination.php
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });

        // breeds
        Schema::create('breeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->json('name')->nullable(); // localized
            $table->json('vital_ranges_override')->nullable(); // breed-specific overrides
            $table->json('common_conditions')->nullable(); // breed predispositions
            $table->integer('avg_weight_kg_min')->nullable();
            $table->integer('avg_weight_kg_max')->nullable();
            $table->integer('lifespan_years_min')->nullable();
            $table->integer('lifespan_years_max')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['species_id', 'code']);
            $table->index(['species_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('breeds');
        Schema::dropIfExists('species');
        Schema::dropIfExists('service_pricing');
        Schema::dropIfExists('service_resources');
        Schema::dropIfExists('service_locales');
        Schema::dropIfExists('services');
    }
};