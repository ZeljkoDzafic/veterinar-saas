<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// db/schema.sql sekcija 07 "Preventivna (vaccinations, deworming, reminders, certificates)"
return new class extends Migration
{
    public function up(): void
    {
        // vaccines (catalog)
        Schema::create('vaccines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->jsonb('name_localized')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('atc_vet_code')->nullable();
            $table->jsonb('target_species')->nullable(); // ['CANINE', 'FELINE']
            $table->jsonb('target_diseases')->nullable(); // ['Rabies', 'Distemper']
            $table->enum('route', ['SC','IM','IN','ORAL']);
            $table->string('dose_volume')->nullable(); // "1 ml"
            $table->jsonb('schedule')->nullable(); // protocol reference
            $table->boolean('is_core')->default(false);
            $table->boolean('requires_cold_chain')->default(true);
            $table->integer('shelf_life_months')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        // GIN index for JSONB column target_species
        DB::statement('CREATE INDEX vaccines_target_species_gin_index ON vaccines USING GIN (target_species jsonb_path_ops)');

        // vaccinations (administered)
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('vaccine_id')->constrained('vaccines')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->foreignId('administered_by')->constrained('users')->restrictOnDelete();
            $table->enum('route', ['SC','IM','IN','ORAL']);
            $table->string('site')->nullable(); // injection site
            $table->decimal('dose_given', 8, 3)->nullable();
            $table->string('dose_unit')->nullable();
            $table->timestamp('administered_at');
            $table->date('next_due_at')->nullable(); // calculated
            $table->string('certificate_number')->nullable()->unique();
            $table->json('certificate_data')->nullable(); // for QR/PDF
            $table->string('certificate_qr_hash')->nullable();
            $table->boolean('is_booster')->default(false);
            $table->text('adverse_reaction')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'animal_id', 'administered_at']);
            $table->index(['organization_id', 'batch_id']);
            $table->index(['next_due_at', 'organization_id']);
            $table->index('certificate_number');
        });

        // vaccination_reminders
        Schema::create('vaccination_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('vaccination_id')->nullable()->constrained('vaccinations')->nullOnDelete();
            $table->foreignId('vaccine_id')->constrained('vaccines')->restrictOnDelete();
            $table->date('due_date');
            $table->enum('status', ['pending','sent','completed','cancelled','overdue'])->default('pending');
            $table->json('sent_channels')->nullable(); // ['push', 'email', 'sms']
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'due_date', 'status']);
            $table->index(['animal_id', 'due_date']);
        });

        // deworming
        Schema::create('deworming', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->foreignId('administered_by')->constrained('users')->restrictOnDelete();
            $table->string('product_name');
            $table->string('active_ingredient')->nullable();
            $table->decimal('dose_given', 8, 3)->nullable();
            $table->string('dose_unit')->nullable();
            $table->enum('route', ['PO','TOP','SC','IM']);
            $table->timestamp('administered_at');
            $table->date('next_due_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'animal_id', 'administered_at']);
            $table->index(['next_due_at', 'organization_id']);
        });

        // vaccination_certificates (issued certificates)
        Schema::create('vaccination_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('certificate_number')->unique();
            $table->string('certificate_type'); // 'rabies', 'eu_pet_passport', 'international', 'custom'
            $table->json('vaccinations_included'); // array of vaccination_ids
            $table->json('data')->nullable(); // full certificate data for QR/PDF
            $table->string('qr_code_hash')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('expires_at')->nullable();
            $table->enum('status', ['valid','revoked','expired'])->default('valid');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'animal_id', 'status']);
            $table->index('certificate_number');
            $table->index('qr_code_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccination_certificates');
        Schema::dropIfExists('deworming');
        Schema::dropIfExists('vaccination_reminders');
        Schema::dropIfExists('vaccinations');
        Schema::dropIfExists('vaccines');
    }
};