<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 09 "Sharing & Consent (consents, data_sharing_requests)"
return new class extends Migration
{
    public function up(): void
    {
        // consents
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->enum('purpose', ['clinical_record','vaccinations','medications','lab_results','billing','marketing']);
            $table->enum('status', ['active','revoked','expired'])->default('active');
            $table->json('scope')->nullable(); // specific record types, date ranges
            $table->json('granted_to')->nullable(); // {organization_id, practitioner_id, role}
            $table->timestamp('granted_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete(); // if staff granted on behalf
            $table->string('consent_form_version')->nullable();
            $table->string('signature_hash')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'owner_id', 'purpose', 'status']);
            $table->index(['animal_id', 'purpose', 'status']);
            $table->index(['status', 'expires_at']);
        });

        // data_sharing_requests
        Schema::create('data_sharing_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); // requesting org
            $table->foreignId('target_organization_id')->constrained('organizations')->cascadeOnDelete(); // holding org
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->json('requested_purposes'); // ['clinical_record', 'vaccinations', ...]
            $table->json('requested_scope')->nullable(); // date range, record types
            $table->enum('status', ['pending','approved','rejected','expired','revoked'])->default('pending');
            $table->text('reason')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('responded_at')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('access_granted_at')->nullable();
            $table->timestamp('access_revoked_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'requested_at']);
            $table->index(['target_organization_id', 'status']);
            $table->index(['owner_id', 'animal_id', 'status']);
        });

        // consent_audit_log (immutable audit trail for consent changes)
        Schema::create('consent_audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consent_id')->constrained('consents')->cascadeOnDelete();
            $table->string('action'); // granted, revoked, expired, scope_changed
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['consent_id', 'changed_at']);
            $table->index(['changed_by', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_audit_log');
        Schema::dropIfExists('data_sharing_requests');
        Schema::dropIfExists('consents');
    }
};