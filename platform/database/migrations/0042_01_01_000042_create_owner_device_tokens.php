<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Push tokens of an owner's devices (mobile app, FCM), behind PUSH_ENABLED (config/push.php).
// A token is a device credential: encrypted in the application layer, looked up by SHA-256.
// Tenant table (organization policy) plus owner-scoped policies so the portal can register and
// revoke ONLY its own devices (the owner context carries no organization).
return new class extends Migration
{
    private const ORG = "organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint";

    public function up(): void
    {
        Schema::create('owner_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->char('token_hash', 64);
            $table->text('token_enc');
            $table->string('platform', 16);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE owner_device_tokens ADD CONSTRAINT owner_device_tokens_platform_check CHECK (platform IN ('android', 'ios'))");
        DB::statement('CREATE UNIQUE INDEX owner_device_tokens_active_idx ON owner_device_tokens (owner_id, token_hash) WHERE revoked_at IS NULL');

        DB::statement('ALTER TABLE owner_device_tokens ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE owner_device_tokens FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY owner_device_tokens_org_isolation ON owner_device_tokens USING ('.self::ORG.') WITH CHECK ('.self::ORG.')');

        $own = 'owner_id = app_current_owner_id()';
        DB::statement("CREATE POLICY owner_device_tokens_owner_select ON owner_device_tokens FOR SELECT USING ({$own})");
        DB::statement("CREATE POLICY owner_device_tokens_owner_insert ON owner_device_tokens FOR INSERT WITH CHECK ({$own} AND organization_id = app_current_owner_org_id())");
        DB::statement("CREATE POLICY owner_device_tokens_owner_update ON owner_device_tokens FOR UPDATE USING ({$own}) WITH CHECK ({$own} AND organization_id = app_current_owner_org_id())");
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_device_tokens');
    }
};
