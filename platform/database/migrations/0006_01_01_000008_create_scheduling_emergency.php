<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 08 "Raspored i hitni (appointments, waitlist, emergency_cases)"
return new class extends Migration
{
    public function up(): void
    {
        // recurrence_rules (must be created before appointments references it)
        Schema::create('recurrence_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('frequency'); // daily, weekly, biweekly, monthly
            $table->integer('interval')->default(1);
            $table->json('by_day')->nullable(); // [1,3,5] for Mon/Wed/Fri
            $table->integer('by_month_day')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->integer('max_occurrences')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'start_date']);
        });

        // appointments
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignId('practitioner_id')->nullable()->constrained('practitioners')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->enum('status', ['requested','held','confirmed','checked_in','in_progress','completed','cancelled','no_show'])->default('requested');
            $table->enum('booking_mode', ['direct','indirect','staff_only','emergency','surgery','hospitalization']);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->integer('duration_minutes');
            $table->integer('buffer_before_minutes')->default(5);
            $table->integer('buffer_after_minutes')->default(5);
            $table->text('reason')->nullable();
            $table->json('triage')->nullable(); // {urgency, category, ai_suggested, confidence}
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->foreignId('recurrence_rule_id')->nullable()->constrained('recurrence_rules')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'starts_at', 'status']);
            $table->index(['organization_id', 'practitioner_id', 'starts_at']);
            $table->index(['organization_id', 'room_id', 'starts_at']);
            $table->index(['animal_id', 'starts_at']);
            $table->index(['owner_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
            // Exclusion constraint for double-booking (handled in application + advisory lock)
        });

        // waitlist
        Schema::create('waitlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignId('preferred_practitioner_id')->nullable()->constrained('practitioners')->nullOnDelete();
            $table->date('preferred_date_from');
            $table->date('preferred_date_to')->nullable();
            $table->json('preferred_time_windows')->nullable(); // [{start: "09:00", end: "12:00"}]
            $table->enum('urgency', ['routine','soon','urgent'])->default('routine');
            $table->enum('status', ['waiting','notified','booked','expired','cancelled'])->default('waiting');
            $table->integer('position')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('booked_at')->nullable();
            $table->foreignId('booked_appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'preferred_date_from']);
            $table->index(['animal_id', 'status']);
        });

        // emergency_cases
        Schema::create('emergency_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('owners')->nullOnDelete();
            $table->string('caller_name')->nullable();
            $table->string('caller_phone')->nullable();
            $table->text('description');
            $table->json('triage_result')->nullable(); // {urgency, category, duration_range, specialty, reasoning, confidence, red_flags}
            $table->enum('triage_urgency', ['emergency','urgent','soon','routine'])->nullable();
            $table->string('recommended_specialty')->nullable();
            $table->foreignId('routed_to_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('routed_to_practitioner_id')->nullable()->constrained('practitioners')->nullOnDelete();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at');
            $table->timestamp('triaged_at')->nullable();
            $table->timestamp('routed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->enum('status', ['received','triaged','routed','accepted','arrived','in_treatment','completed','referred','cancelled'])->default('received');
            $table->text('outcome')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'received_at']);
            $table->index(['routed_to_organization_id', 'status']);
            $table->index(['animal_id', 'received_at']);
        });

        // emergency_routing_log
        Schema::create('emergency_routing_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emergency_case_id')->constrained('emergency_cases')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->integer('estimated_duration_min')->nullable();
            $table->boolean('has_species_capability')->default(false);
            $table->boolean('has_emergency_capability')->default(false);
            $table->boolean('has_duty_shift')->default(false);
            $table->enum('result', ['contacted','accepted','declined','timeout','unreachable'])->nullable();
            $table->timestamp('contacted_at');
            $table->timestamp('responded_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['emergency_case_id', 'contacted_at']);
            $table->index(['organization_id', 'contacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_routing_log');
        Schema::dropIfExists('emergency_cases');
        Schema::dropIfExists('waitlist');
        Schema::dropIfExists('recurrence_rules');
        Schema::dropIfExists('appointments');
    }
};