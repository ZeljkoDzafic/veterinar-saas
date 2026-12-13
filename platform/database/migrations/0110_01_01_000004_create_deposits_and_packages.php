<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// E-02 / ADR-0021: appointment deposits and prepaid service packages (behind the `deposits_packages` flag, default off).
//
//  - services: the deposit RULE per service (amount or percent, payment deadline, cancellation policy, no-show).
//    No prices live in code: the practice fills them in. `deposit_mode = 'none'` (default) means no deposit.
//  - appointment_deposits: one deposit per appointment, a small state machine (pending, paid, applied, refund_pending,
//    refunded, forfeited, expired, cancelled). Payment itself goes through the PaymentGateway interface (Null by default,
//    fail-closed) or is recorded by staff at the reception. Fiscalization is NOT touched here.
//  - service_packages: the catalogue (N sessions of listed services, optional price, validity, refund rule overrides).
//  - owner_packages: a purchase with balance (sessions used/total), expiry and a link to the invoice.
//  - owner_package_redemptions: one row per session used on an appointment (reversible).
// All four are tenant tables: FORCE RLS + fail-closed org policy. The owner portal gets additive SELECT-only policies
// for the owner's OWN deposits, packages and redemptions (app_current_owner_id(), migration 0031).
return new class extends Migration
{
    private const ORG = "organization_id = NULLIF(current_setting('app.current_organization_id', true), '')::bigint";

    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('deposit_mode', 10)->default('none');
            $table->decimal('deposit_value', 12, 2)->nullable();
            $table->unsignedSmallInteger('deposit_due_hours')->nullable();
            $table->unsignedSmallInteger('deposit_refund_hours')->nullable();
            $table->boolean('deposit_forfeit_on_no_show')->default(true);
        });
        DB::statement("ALTER TABLE services ADD CONSTRAINT services_deposit_mode_check CHECK (deposit_mode IN ('none', 'fixed', 'percent'))");
        DB::statement("ALTER TABLE services ADD CONSTRAINT services_deposit_value_check CHECK (deposit_mode = 'none' OR (deposit_value IS NOT NULL AND deposit_value > 0 AND (deposit_mode <> 'percent' OR deposit_value <= 100)))");

        Schema::create('appointment_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BAM');
            $table->string('status', 16)->default('pending');
            $table->timestamp('due_at');
            $table->timestamp('refund_deadline_at')->nullable();
            $table->boolean('forfeit_on_no_show')->default(true);
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->string('provider', 30)->nullable();
            $table->string('provider_reference', 120)->nullable();
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('forfeited_at')->nullable();
            $table->string('resolution', 30)->nullable();
            $table->foreignId('applied_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('appointment_id');
            $table->index(['organization_id', 'status', 'due_at']);
            $table->index(['owner_id', 'status']);
        });
        DB::statement("ALTER TABLE appointment_deposits ADD CONSTRAINT appointment_deposits_status_check CHECK (status IN ('pending', 'paid', 'applied', 'refund_pending', 'refunded', 'forfeited', 'expired', 'cancelled'))");
        DB::statement('ALTER TABLE appointment_deposits ADD CONSTRAINT appointment_deposits_amount_check CHECK (amount > 0)');
        DB::statement("ALTER TABLE appointment_deposits ADD CONSTRAINT appointment_deposits_payment_method_check CHECK (payment_method IS NULL OR payment_method IN ('cash', 'card', 'bank_transfer', 'online', 'other'))");

        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->json('service_ids');
            $table->unsignedSmallInteger('sessions');
            $table->decimal('price', 12, 2)->nullable();
            $table->char('currency', 3)->default('BAM');
            $table->decimal('vat_rate', 5, 2)->nullable();
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->boolean('refundable')->default(true);
            $table->unsignedSmallInteger('refund_window_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
        });
        DB::statement('ALTER TABLE service_packages ADD CONSTRAINT service_packages_sessions_check CHECK (sessions > 0)');
        DB::statement('ALTER TABLE service_packages ADD CONSTRAINT service_packages_price_check CHECK (price IS NULL OR price >= 0)');

        Schema::create('owner_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('service_package_id')->nullable()->constrained('service_packages')->nullOnDelete();
            $table->string('name', 160);
            $table->json('service_ids');
            $table->unsignedSmallInteger('sessions_total');
            $table->unsignedSmallInteger('sessions_used')->default(0);
            $table->decimal('price_paid', 12, 2)->nullable();
            $table->char('currency', 3)->default('BAM');
            $table->string('status', 20)->default('pending_payment');
            $table->boolean('refundable')->default(true);
            $table->unsignedSmallInteger('refund_window_days')->nullable();
            $table->timestamp('purchased_at');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['owner_id', 'status']);
        });
        DB::statement("ALTER TABLE owner_packages ADD CONSTRAINT owner_packages_status_check CHECK (status IN ('pending_payment', 'active', 'exhausted', 'expired', 'refunded', 'cancelled'))");
        DB::statement('ALTER TABLE owner_packages ADD CONSTRAINT owner_packages_sessions_check CHECK (sessions_total > 0 AND sessions_used >= 0 AND sessions_used <= sessions_total)');

        Schema::create('owner_package_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_package_id')->constrained('owner_packages')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->timestamp('redeemed_at');
            $table->timestamp('reversed_at')->nullable();
            $table->string('reversed_reason', 30)->nullable();
            $table->foreignId('redeemed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['owner_package_id', 'reversed_at']);
        });
        // One live redemption per appointment: a session cannot be spent twice on the same appointment.
        DB::statement('CREATE UNIQUE INDEX owner_package_redemptions_live_appointment_idx ON owner_package_redemptions (appointment_id) WHERE reversed_at IS NULL AND appointment_id IS NOT NULL');

        foreach (['appointment_deposits', 'service_packages', 'owner_packages', 'owner_package_redemptions'] as $t) {
            DB::statement("ALTER TABLE {$t} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$t} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$t}_org_isolation ON {$t} USING (".self::ORG.') WITH CHECK ('.self::ORG.')');
        }

        // Owner portal: read-only access to the owner's OWN rows (no write policy exists for the owner role).
        DB::statement('CREATE POLICY appointment_deposits_owner_select ON appointment_deposits FOR SELECT USING (owner_id = app_current_owner_id())');
        DB::statement('CREATE POLICY owner_packages_owner_select ON owner_packages FOR SELECT USING (owner_id = app_current_owner_id())');
        DB::statement('CREATE POLICY owner_package_redemptions_owner_select ON owner_package_redemptions FOR SELECT USING (owner_package_id IN (SELECT op.id FROM owner_packages op WHERE op.owner_id = app_current_owner_id()))');
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_package_redemptions');
        Schema::dropIfExists('owner_packages');
        Schema::dropIfExists('service_packages');
        Schema::dropIfExists('appointment_deposits');
        DB::statement('ALTER TABLE services DROP CONSTRAINT IF EXISTS services_deposit_value_check');
        DB::statement('ALTER TABLE services DROP CONSTRAINT IF EXISTS services_deposit_mode_check');
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['deposit_mode', 'deposit_value', 'deposit_due_hours', 'deposit_refund_hours', 'deposit_forfeit_on_no_show']);
        });
    }
};
