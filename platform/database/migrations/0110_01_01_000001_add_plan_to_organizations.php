<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// D-01 / ADR-0020: plan of an organization. The plan DEFINITIONS (limits, entitlements, no prices) live in
// config/plans.php; the row only stores which plan the platform admin assigned. NULL = config('plans.default').
// Trial and subscription dates already exist (`trial_ends_at`, `subscription_ends_at`). No new table, so the
// RLS inventory is unchanged (organizations keeps its identity policies).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('plan_code', 40)->nullable();
            $table->timestamp('plan_assigned_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['plan_code', 'plan_assigned_at']);
        });
    }
};
