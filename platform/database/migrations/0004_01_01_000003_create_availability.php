<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 03 "Dostupnost (practitioners, rooms, schedules, absences)"
return new class extends Migration
{
    public function up(): void
    {
        // practitioners
        Schema::create('practitioners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('title')->nullable(); // dr., mr., prof.
            $table->string('license_number')->nullable();
            $table->enum('license_status', ['pending','verified','rejected','expired','suspended'])->default('pending');
            $table->string('license_jurisdiction', 10)->nullable();
            $table->json('specialties')->nullable(); // ['surgery', 'cardiology', 'dermatology']
            $table->json('languages')->nullable(); // ['bs', 'sr', 'en']
            $table->enum('provider_role', ['vet','vet_technician','surgeon','anesthesiologist','specialist','reception','manager']);
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('avatar')->nullable();
            $table->json('settings')->nullable(); // calendar_color, notification_prefs
            $table->boolean('is_active')->default(true);
            $table->boolean('accepts_emergency')->default(false);
            $table->timestamp('hired_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
            $table->index(['organization_id', 'provider_role']);
            $table->index('license_number');
        });

        // practitioner_locales
        Schema::create('practitioner_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practitioner_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('title')->nullable();
            $table->text('bio')->nullable();
            $table->unique(['practitioner_id', 'locale']);
        });

        // rooms
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['exam','surgery','hospitalization','imaging','lab','treatment','isolation','recovery','dental','ultrasound','endoscopy']);
            $table->integer('capacity')->default(1);
            $table->json('equipment')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_sterilization')->default(false);
            $table->integer('sterilization_duration_minutes')->default(30);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
            $table->index(['organization_id', 'type']);
        });

        // room_locales
        Schema::create('room_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->unique(['room_id', 'locale']);
        });

        // schedules (recurring weekly patterns)
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practitioner_id')->nullable()->constrained('practitioners')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->cascadeOnDelete();
            $table->string('name');
            $table->tinyInteger('day_of_week'); // 0=Sunday ... 6=Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('slot_interval_minutes', [5, 10, 15, 20, 30, 60])->default(15);
            $table->json('booking_modes')->nullable(); // ['direct', 'indirect']
            $table->json('service_types')->nullable(); // filter which services can be booked
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->json('exceptions')->nullable(); // specific dates to skip
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
            $table->index(['practitioner_id', 'day_of_week']);
            $table->index(['room_id', 'day_of_week']);
        });

        // absences
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practitioner_id')->nullable()->constrained('practitioners')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->cascadeOnDelete();
            $table->enum('type', ['vacation','sick','education','other']);
            $table->enum('visibility', ['full','busy_mask_only'])->default('full');
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable(); // if partial day
            $table->time('end_time')->nullable();
            $table->string('reason')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->json('recurrence_rule')->nullable(); // rrule string
            $table->timestamps();

            $table->index(['organization_id', 'start_date', 'end_date']);
            $table->index(['practitioner_id', 'start_date', 'end_date']);
            $table->index(['room_id', 'start_date', 'end_date']);
        });

        // emergency_duty_shifts
        Schema::create('emergency_duty_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practitioner_id')->constrained('practitioners')->cascadeOnDelete();
            $table->enum('duty_type', ['day','night','weekend','holiday','24h']);
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_primary')->default(true);
            $table->json('backup_practitioner_ids')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'date']);
            $table->index(['practitioner_id', 'date']);
            $table->unique(['organization_id', 'date', 'duty_type', 'practitioner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_duty_shifts');
        Schema::dropIfExists('absences');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('room_locales');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('practitioner_locales');
        Schema::dropIfExists('practitioners');
    }
};