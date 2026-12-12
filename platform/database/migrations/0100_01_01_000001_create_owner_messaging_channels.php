<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Spec 008 / ADR-0019: messaging channels (Telegram, Viber, WhatsApp) for owner OTP and reminders.
//
//  - owner_channel_links: which chat id belongs to which owner row on which channel. The external
//    id is encrypted at rest (cast); `external_hash` (HMAC) is used only to find the link from a
//    webhook (STOP). Consent itself lives in owners.preferences.consent_channels.
//  - owner_channel_link_tokens: one-time, expiring token handed out at reception (link / QR / code).
//    Only the SHA-256 is stored. Completion happens from a signature-verified webhook that knows
//    the token and nothing else, so lookup by token hash runs in the system scope.
//  - organization_channel_settings: a practice may switch a platform-enabled channel off for itself.
//    No secrets here: credentials are platform level (environment / secrets manager).
//  - channel_webhook_events: idempotency ledger (a provider retry never acts twice). Platform level,
//    no tenant data: FORCE RLS with a deny-all policy, only the system role (BYPASSRLS, used after
//    the signature check) reads and writes it.
// Tenant tables: FORCE RLS + fail-closed org policy.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_channel_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('channel', 20);
            $table->text('external_id');
            $table->char('external_hash', 64);
            $table->string('status', 12)->default('active');
            $table->string('stopped_reason', 30)->nullable();
            $table->timestampTz('linked_at');
            $table->timestampTz('stopped_at')->nullable();
            $table->timestamps();

            $table->unique(['owner_id', 'channel']);
            $table->index(['channel', 'external_hash']);
            $table->index(['organization_id', 'owner_id']);
        });
        DB::statement("ALTER TABLE owner_channel_links ADD CONSTRAINT owner_channel_links_channel_check CHECK (channel IN ('telegram', 'viber', 'whatsapp'))");
        DB::statement("ALTER TABLE owner_channel_links ADD CONSTRAINT owner_channel_links_status_check CHECK (status IN ('active', 'stopped'))");

        Schema::create('owner_channel_link_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 20);
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['owner_id', 'channel']);
        });
        DB::statement("ALTER TABLE owner_channel_link_tokens ADD CONSTRAINT owner_channel_link_tokens_channel_check CHECK (channel IN ('telegram', 'viber', 'whatsapp'))");

        Schema::create('organization_channel_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->boolean('enabled')->default(true);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'channel']);
        });
        DB::statement("ALTER TABLE organization_channel_settings ADD CONSTRAINT organization_channel_settings_channel_check CHECK (channel IN ('telegram', 'viber', 'whatsapp', 'sms', 'mail', 'push'))");

        Schema::create('channel_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->string('event_id', 120);
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['channel', 'event_id']);
        });

        // The reminder log records the channel that carried (or failed) a reminder: add the new chat channels.
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_channel_check');
        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_channel_check CHECK (channel IN ('database', 'mail', 'sms', 'whatsapp', 'push', 'telegram', 'viber'))");

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        foreach (['owner_channel_links', 'owner_channel_link_tokens', 'organization_channel_settings'] as $t) {
            DB::statement("ALTER TABLE {$t} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$t} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$t}_org_isolation ON {$t}
                USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");
        }

        DB::statement('ALTER TABLE channel_webhook_events ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE channel_webhook_events FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY channel_webhook_events_system_only ON channel_webhook_events USING (false) WITH CHECK (false)');
    }

    public function down(): void
    {
        DB::statement("DELETE FROM notifications WHERE channel IN ('telegram', 'viber')");
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_channel_check');
        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_channel_check CHECK (channel IN ('database', 'mail', 'sms', 'whatsapp', 'push'))");
        Schema::dropIfExists('channel_webhook_events');
        Schema::dropIfExists('organization_channel_settings');
        Schema::dropIfExists('owner_channel_link_tokens');
        Schema::dropIfExists('owner_channel_links');
    }
};
