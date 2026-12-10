<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A-05 + A-09 (AUDIT-2026-12 S4, S5; AGENTS rule 6 / ADR-0009).
//
// 1. Public emergency status is addressed by an unguessable token, not by the row id (IDOR).
//    Only a SHA-256 hash of the token is stored, so a database leak does not yield working links.
// 2. emergency_cases.organization_id becomes nullable: a public intake case belongs to no
//    organization until it is routed (routed_to_organization_id).
// 3. Owner coordinates are removed. Rule 6: coordinates of owners/animals are never persisted.
//    Destructive by design (no production data exists yet; rule 6 outranks the additive-only
//    migration convention). Organization (practice) coordinates are business data and stay.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_cases', function (Blueprint $table) {
            $table->char('public_token_hash', 64)->nullable()->unique();
        });
        DB::statement('ALTER TABLE emergency_cases ALTER COLUMN organization_id DROP NOT NULL');

        Schema::table('owners', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'geocode_expires_at', 'geocode_status']);
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('geocode_expires_at')->nullable();
            $table->string('geocode_status')->default('pending');
        });

        Schema::table('emergency_cases', function (Blueprint $table) {
            $table->dropColumn('public_token_hash');
        });
    }
};
