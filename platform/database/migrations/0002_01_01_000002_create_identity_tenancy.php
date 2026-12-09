<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 02 "Identitet i tenancija"
return new class extends Migration
{
    public function up(): void
    {
        // countries
        Schema::create('countries', function (Blueprint $table) {
            $table->char('code', 2)->primary();
            $table->string('name_bs')->nullable();
            $table->string('name_sr')->nullable();
            $table->string('name_sr_cyrl')->nullable();
            $table->string('name_hr')->nullable();
            $table->string('name_sl')->nullable();
            $table->string('name_mk')->nullable();
            $table->string('name_en')->nullable();
            $table->string('currency_code', 3)->nullable();
            $table->string('phone_prefix')->nullable();
            $table->string('emergency_number')->nullable();
            $table->json('timezones')->nullable();
            $table->json('regions')->nullable();
            $table->boolean('is_eu')->default(false);
            $table->boolean('is_active')->default(true);
        });

        // organizations
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('postal_code')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('license_number')->nullable();
            $table->string('vat_number')->nullable();
            $table->string('fiscalization_jurisdiction', 10)->default('fbi');
            $table->enum('status', ['pending','active','suspended','closed'])->default('pending');
            $table->json('settings')->nullable();
            $table->json('branding')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('country_code')->references('code')->on('countries')->nullOnDelete();
            $table->index(['status', 'country_code']);
            $table->index('slug');
        });

        // organization_locales
        Schema::create('organization_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->unique(['organization_id', 'locale']);
        });

        // users
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('email_verified_at')->nullable();
            $table->string('password');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone')->nullable();
            $table->string('avatar')->nullable();
            $table->enum('status', ['active','inactive','suspended'])->default('active');
            $table->json('preferences')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'email']);
        });

        // user_organizations (pivot with roles)
        Schema::create('user_organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->json('roles')->nullable(); // ['admin', 'vet', 'reception', 'manager']
            $table->json('permissions')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();
            $table->unique(['user_id', 'organization_id']);
            $table->index(['organization_id', 'is_default']);
        });

        // roles
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // platform_admin, org_admin, vet, technician, reception, owner
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // user_roles (user-organization-role)
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->unique(['user_id', 'organization_id', 'role_id']);
            $table->index(['organization_id', 'role_id']);
        });

        // memberships (subscription)
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('plan'); // starter, professional, enterprise
            $table->string('billing_cycle'); // monthly, yearly
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('BAM');
            $table->enum('status', ['trial','active','past_due','cancelled','expired'])->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('payment_provider')->nullable(); // stripe, paypal, manual
            $table->string('payment_provider_subscription_id')->nullable();
            $table->json('features')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('user_organizations');
        Schema::dropIfExists('users');
        Schema::dropIfExists('organization_locales');
        Schema::dropIfExists('organizations');
        Schema::dropIfExists('countries');
    }
};