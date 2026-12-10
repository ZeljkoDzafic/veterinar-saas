<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// VS-008 (003-integrated): gazdinstva, stada i karenca (withdrawal periods).
// Katalog pravila je verzionisan; potvrdu primjene i rokova radi ovlašteni veterinar.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('owners')->nullOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
        });

        Schema::create('farm_herds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('head_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'farm_id']);
        });

        // Verzionisani katalog pravila karence: {product_key: {meat_days, milk_days, eggs_days}}
        Schema::create('withdrawal_rule_catalogues', function (Blueprint $table) {
            $table->id();
            $table->string('version')->unique();
            $table->enum('status', ['pending_verification', 'active', 'retired'])->default('pending_verification');
            $table->json('rules');
            $table->string('source_reference')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('withdrawal_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_herd_id')->nullable()->constrained('farm_herds')->nullOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->string('product_key');
            $table->string('product_name')->nullable();
            $table->string('rule_version');
            $table->boolean('rule_version_verified')->default(false);
            $table->timestamp('administered_at');
            $table->timestamp('meat_until');
            $table->timestamp('milk_until')->nullable();
            $table->timestamp('eggs_until')->nullable();
            $table->foreignId('confirmed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'farm_id']);
            $table->index(['organization_id', 'meat_until']);
        });

        // RLS kao i ostale tenant tabele (fail-closed je u 0018 za navedene tabele;
        // ovdje se postavljaju politike za nove tabele).
        foreach (['farms', 'farm_herds', 'withdrawal_confirmations'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("
                CREATE POLICY {$table}_org_isolation ON {$table}
                USING (organization_id = current_setting('app.current_organization_id', true)::bigint)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawal_confirmations');
        Schema::dropIfExists('withdrawal_rule_catalogues');
        Schema::dropIfExists('farm_herds');
        Schema::dropIfExists('farms');
    }
};
