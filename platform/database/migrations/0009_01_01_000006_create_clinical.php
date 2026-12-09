<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 06 "Klinika (encounters, clinical_records, medications, vital_signs, lab_results, anesthesia, surgery)"
return new class extends Migration
{
    public function up(): void
    {
        // encounters
        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('practitioner_id')->nullable()->constrained('practitioners')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->enum('type', ['consultation','vaccination','surgery','emergency','hospitalization','recheck','telemedicine','euthanasia']);
            $table->enum('status', ['planned','in_progress','completed','cancelled'])->default('planned');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('chief_complaint')->nullable();
            $table->text('history')->nullable();
            $table->json('vital_signs')->nullable(); // snapshot at start
            $table->json('triage')->nullable(); // {urgency, category, ai_suggested}
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'animal_id', 'started_at']);
            $table->index(['organization_id', 'practitioner_id', 'started_at']);
            $table->index(['organization_id', 'type', 'status']);
            $table->index(['organization_id', 'status', 'started_at']);
        });

        // clinical_records (SOAP, immutable after sign)
        Schema::create('clinical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->enum('record_type', ['soap','anesthesia','surgery','hospitalization','discharge','referral','certificate','prescription']);
            $table->enum('status', ['draft','signed','corrected','entered_in_error'])->default('draft');
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('plan')->nullable();
            $table->json('structured_data')->nullable(); // for anesthesia/surgery/hospitalization specific fields
            $table->json('attachments')->nullable(); // file references
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signature_hash')->nullable(); // cryptographic hash
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('previous_version_id')->nullable()->constrained('clinical_records')->nullOnDelete();
            $table->text('correction_reason')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'animal_id', 'record_type']);
            $table->index(['encounter_id', 'record_type']);
            $table->index(['author_id', 'status']);
            $table->index(['status', 'signed_at']);
            $table->unique(['encounter_id', 'record_type', 'version']);
        });

        // medications (prescriptions & administrations)
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('clinical_record_id')->nullable()->constrained('clinical_records')->nullOnDelete();
            $table->foreignId('prescriber_id')->constrained('users')->restrictOnDelete();
            $table->string('name'); // drug name
            $table->string('active_ingredient')->nullable();
            $table->string('concentration')->nullable(); // e.g., "50 mg/ml"
            $table->enum('route', ['PO','SC','IM','IV','TOP']);
            $table->decimal('dose_amount', 10, 3)->nullable(); // amount per dose
            $table->string('dose_unit')->nullable(); // mg, ml, tablet
            $table->string('frequency'); // SID, BID, TID, QID, PRN, custom
            $table->string('duration')->nullable(); // "7 days", "until gone"
            $table->text('instructions')->nullable();
            $table->enum('status', ['active','completed','stopped'])->default('active');
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->boolean('is_cri')->default(false); // Constant Rate Infusion
            $table->json('cri_details')->nullable(); // {fluid, rate_ml_h, additives: []}
            $table->string('batch_number')->nullable();
            $table->date('expiry_date')->nullable();
            $table->boolean('is_controlled')->default(false);
            $table->string('controlled_schedule')->nullable(); // I, II, III, IV, V
            $table->json('administrations')->nullable(); // log of administrations
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'animal_id', 'status']);
            $table->index(['organization_id', 'prescriber_id', 'started_at']);
            $table->index(['organization_id', 'is_controlled', 'status']);
        });

        // vital_signs (time-series per encounter)
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->decimal('temperature_c', 4, 1)->nullable();
            $table->integer('heart_rate')->nullable(); // bpm
            $table->integer('respiratory_rate')->nullable(); // breaths/min
            $table->string('blood_pressure')->nullable(); // "120/80"
            $table->integer('spo2')->nullable(); // %
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->string('bcs')->nullable(); // Body Condition Score 1-9
            $table->string('pain_score')->nullable(); // e.g., "3/10", "moderate"
            $table->json('capillary_refill')->nullable(); // {time_sec, color}
            $table->json('mucous_membranes')->nullable(); // {color, moisture}
            $table->json('additional')->nullable();
            $table->timestamps();

            $table->index(['encounter_id', 'recorded_at']);
            $table->index(['animal_id', 'recorded_at']);
        });

        // lab_results
        Schema::create('lab_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('test_name');
            $table->string('test_code')->nullable(); // LOINC or internal
            $table->string('category')->nullable(); // hematology, biochemistry, urinalysis, cytology, microbiology
            $table->json('results'); // [{name, value, unit, ref_low, ref_high, flag, interpretation}]
            $table->string('lab_name')->nullable();
            $table->string('lab_accession_number')->nullable();
            $table->enum('status', ['pending','in_progress','completed','cancelled','amended'])->default('pending');
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->text('interpretation')->nullable();
            $table->json('attachments')->nullable(); // PDF reports
            $table->timestamps();

            $table->index(['organization_id', 'animal_id', 'reported_at']);
            $table->index(['encounter_id', 'status']);
            $table->index(['test_code', 'reported_at']);
        });

        // anesthesia_records (structured, immutable)
        Schema::create('anesthesia_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('anesthetist_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('surgeon_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('asa_class', ['I','II','III','IV','V','VI'])->nullable();
            $table->text('premedication')->nullable();
            $table->text('induction')->nullable();
            $table->text('maintenance')->nullable();
            $table->json('ventilation')->nullable(); // {mode, tidal_volume, rate, fio2, peep}
            $table->json('monitoring')->nullable(); // {ecg, spo2, etco2, nibp, temp, neuromuscular}
            $table->json('drugs_administered')->nullable(); // [{drug, dose, route, time, batch}]
            $table->json('fluids_administered')->nullable(); // [{type, volume_ml, rate_ml_h}]
            $table->json('complications')->nullable();
            $table->json('recovery')->nullable(); // {score, time_min, complications}
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'animal_id', 'started_at']);
            $table->index(['anesthetist_id', 'started_at']);
        });

        // surgery_records (structured, immutable)
        Schema::create('surgery_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('surgeon_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assistant_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('anesthetist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('procedure_name');
            $table->string('procedure_code')->nullable(); // ICD-10-PCS or local
            $table->enum('wound_class', ['clean','clean_contaminated','contaminated','dirty'])->nullable();
            $table->text('indication')->nullable();
            $table->text('description')->nullable();
            $table->text('findings')->nullable();
            $table->text('complications')->nullable();
            $table->json('specimens')->nullable();
            $table->json('implants')->nullable();
            $table->json('drugs_administered')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'animal_id', 'started_at']);
            $table->index(['surgeon_id', 'started_at']);
            $table->index(['procedure_code', 'started_at']);
        });

        // hospitalization_records (structured, immutable)
        Schema::create('hospitalization_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('attending_vet_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cage_id')->nullable()->constrained('rooms')->nullOnDelete(); // hospitalization room
            $table->text('admission_reason')->nullable();
            $table->json('treatment_plan')->nullable();
            $table->json('monitoring_schedule')->nullable(); // {vitals_every_h, fluid_check_every_h, medication_times}
            $table->json('daily_notes')->nullable(); // [{date, subjective, objective, plan, vet_id}]
            $table->json('fluid_therapy')->nullable(); // [{date, type, volume_ml, rate, additives}]
            $table->json('nutrition')->nullable(); // [{date, type, amount, route}]
            $table->timestamp('admitted_at');
            $table->timestamp('discharged_at')->nullable();
            $table->enum('discharge_status', ['recovered','improved','stable','transferred','deceased','euthanized','ama'])->nullable();
            $table->text('discharge_instructions')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'animal_id', 'admitted_at']);
            $table->index(['attending_vet_id', 'admitted_at']);
            $table->index(['cage_id', 'admitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hospitalization_records');
        Schema::dropIfExists('surgery_records');
        Schema::dropIfExists('anesthesia_records');
        Schema::dropIfExists('lab_results');
        Schema::dropIfExists('vital_signs');
        Schema::dropIfExists('medications');
        Schema::dropIfExists('clinical_records');
        Schema::dropIfExists('encounters');
    }
};