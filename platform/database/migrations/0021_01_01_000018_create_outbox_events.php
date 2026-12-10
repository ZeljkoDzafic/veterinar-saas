<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// WS2 (003-integrated): transactional outbox za domenske događaje.
// Događaj nastaje u istoj DB transakciji kao poslovna promjena —
// nema poslovne promjene bez evidencije, ni evidencije bez promjene.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type');
            $table->string('aggregate_type');
            $table->string('aggregate_id')->nullable();
            $table->json('payload');
            $table->enum('status', ['pending', 'processed', 'failed'])->default('pending');
            $table->timestamp('occurred_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'occurred_at']);
            $table->index(['event_type', 'occurred_at']);
        });

        DB::statement('ALTER TABLE outbox_events ENABLE ROW LEVEL SECURITY');
        DB::statement("
            CREATE POLICY outbox_events_org_isolation ON outbox_events
            USING (organization_id IS NULL OR organization_id = current_setting('app.current_organization_id', true)::bigint)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
    }
};
