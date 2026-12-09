<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 12 "Notifikacije i dokumenti (notifications, notification_templates, documents)"
return new class extends Migration
{
    public function up(): void
    {
        // notification_templates
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete(); // null = global
            $table->string('key')->unique(); // appointment_reminder, vaccination_due, etc.
            $table->string('channel'); // push, email, sms, whatsapp
            $table->json('subject')->nullable(); // localized
            $table->json('body')->nullable(); // localized, with placeholders
            $table->json('variables')->nullable(); // allowed variables list
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'key', 'channel']);
        });

        // notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // class name
            $table->foreignId('notifiable_id')->nullable();
            $table->string('notifiable_type')->nullable();
            $table->json('data');
            $table->enum('channel', ['database','mail','sms','whatsapp','push']);
            $table->enum('status', ['pending','sent','delivered','failed','read'])->default('pending');
            $table->integer('priority')->default(5); // 1=highest
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->foreignId('template_id')->nullable()->constrained('notification_templates')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'scheduled_at']);
            $table->index(['notifiable_type', 'notifiable_id', 'status']);
            $table->index(['channel', 'status']);
        });

        // documents (general document storage)
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // invoice, certificate, report, consent_form, lab_result, prescription, image, other
            $table->foreignId('owner_id')->nullable()->constrained('owners')->nullOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('clinical_record_id')->nullable()->constrained('clinical_records')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('vaccination_id')->nullable()->constrained('vaccinations')->nullOnDelete();
            $table->string('filename');
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->string('storage_disk'); // documents (S3/MinIO)
            $table->string('storage_path');
            $table->string('checksum'); // SHA-256
            $table->json('metadata')->nullable(); // pages, dimensions, etc.
            $table->enum('visibility', ['private','owner','organization','public'])->default('private');
            $table->enum('status', ['uploading','processing','ready','failed','archived'])->default('uploading');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'type', 'status']);
            $table->index(['owner_id', 'type']);
            $table->index(['animal_id', 'type']);
            $table->index(['encounter_id', 'type']);
            $table->index('checksum');
        });

        // document_shares (temporary access links)
        Schema::create('document_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('token')->unique(); // unguessable
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->json('allowed_emails')->nullable(); // if restricted
            $table->timestamp('expires_at');
            $table->integer('max_access_count')->nullable();
            $table->integer('access_count')->default(0);
            $table->timestamp('last_accessed_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['token', 'is_active']);
            $table->index(['document_id', 'is_active']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_shares');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_templates');
    }
};