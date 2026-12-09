<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 11 "Komercijalno (invoices, payments, fiscalization, inventory)"
return new class extends Migration
{
    public function up(): void
    {
        // invoices
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->string('invoice_number')->unique();
            $table->string('fiscal_number')->nullable()->unique(); // from fiscalization
            $table->enum('type', ['standard','proforma','credit_note','debit_note'])->default('standard');
            $table->enum('status', ['draft','issued','paid','partially_paid','overdue','cancelled','refunded'])->default('draft');
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('paid_at')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('BAM');
            $table->string('fiscalization_jurisdiction', 10)->nullable();
            $table->json('fiscalization_response')->nullable();
            $table->string('fiscalization_qr')->nullable();
            $table->json('fiscalization_errors')->nullable();
            $table->json('line_items'); // [{description, quantity, unit_price, vat_rate, service_id, ...}]
            $table->json('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status', 'issue_date']);
            $table->index(['owner_id', 'status']);
            $table->index('invoice_number');
            $table->index('fiscal_number');
        });

        // payments
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('payment_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('BAM');
            $table->enum('method', ['cash','card','bank_transfer','mobile','insurance','other']);
            $table->enum('status', ['pending','completed','failed','refunded','cancelled'])->default('pending');
            $table->string('transaction_id')->nullable(); // external payment ref
            $table->string('provider')->nullable(); // stripe, paypal, infobip, etc.
            $table->json('provider_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'paid_at']);
            $table->index(['invoice_id', 'status']);
            $table->index('payment_number');
            $table->index('transaction_id');
        });

        // fiscalization_log
        Schema::create('fiscalization_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('jurisdiction', 10);
            $table->string('request_type'); // 'fiscalize', 'refund', 'void', 'status_check'
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->enum('status', ['success','failed','pending'])->default('pending');
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->string('fiscal_number')->nullable();
            $table->string('qr_code')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'requested_at']);
            $table->index(['invoice_id', 'requested_at']);
            $table->index(['jurisdiction', 'status']);
        });

        // inventory_items
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50)->nullable(); // SKU
            $table->string('name');
            $table->json('name_localized')->nullable();
            $table->enum('type', ['medication','vaccine','consumable','controlled_substance','diet','other']);
            $table->string('manufacturer')->nullable();
            $table->string('atc_vet_code')->nullable();
            $table->string('active_ingredient')->nullable();
            $table->string('concentration')->nullable(); // "50 mg/ml"
            $table->string('form')->nullable(); // tablet, injection, syrup, etc.
            $table->string('pack_size')->nullable(); // "10 x 1 ml"
            $table->json('target_species')->nullable();
            $table->json('indications')->nullable();
            $table->json('contraindications')->nullable();
            $table->json('withdrawal_times')->nullable(); // {meat_days, milk_days, eggs_days}
            $table->boolean('requires_cold_chain')->default(false);
            $table->boolean('is_controlled')->default(false);
            $table->string('controlled_schedule')->nullable(); // I, II, III, IV, V
            $table->boolean('requires_batch_tracking')->default(false);
            $table->boolean('requires_expiry_tracking')->default(false);
            $table->decimal('min_stock_level', 10, 3)->default(0);
            $table->decimal('reorder_level', 10, 3)->default(0);
            $table->decimal('reorder_quantity', 10, 3)->default(0);
            $table->string('default_unit')->default('pcs'); // pcs, ml, mg, kg
            $table->decimal('purchase_price', 12, 4)->nullable();
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->decimal('vat_rate', 5, 2)->default(17.00);
            $table->string('currency', 3)->default('BAM');
            $table->json('supplier_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'type', 'is_active']);
            $table->index(['organization_id', 'is_controlled']);
            $table->index(['organization_id', 'requires_batch_tracking']);
        });

        // inventory_batches
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('batch_number');
            $table->date('manufacture_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('quantity_received', 10, 3);
            $table->decimal('quantity_remaining', 10, 3);
            $table->decimal('unit_cost', 12, 4)->nullable();
            $table->string('supplier_name')->nullable();
            $table->string('supplier_batch_ref')->nullable();
            $table->string('invoice_ref')->nullable();
            $table->enum('status', ['active','expired','recalled','depleted','quarantine'])->default('active');
            $table->json('storage_conditions')->nullable(); // {temp_min, temp_max, humidity}
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'inventory_item_id', 'batch_number']);
            $table->index(['organization_id', 'expiry_date', 'status']);
            $table->index(['inventory_item_id', 'status']);
        });

        // inventory_movements
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->enum('type', ['receipt','dispense','administration','waste','adjustment','transfer','return']);
            $table->decimal('quantity', 10, 3);
            $table->string('unit')->nullable();
            $table->decimal('unit_cost', 12, 4)->nullable();
            $table->foreignId('source_location_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('destination_location_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('related_animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('related_encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('related_medication_id')->nullable()->constrained('medications')->nullOnDelete();
            $table->foreignId('related_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); // for controlled substances
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['organization_id', 'occurred_at']);
            $table->index(['inventory_item_id', 'occurred_at']);
            $table->index(['batch_id', 'occurred_at']);
            $table->index(['type', 'occurred_at']);
            $table->index(['performed_by', 'occurred_at']);
        });

        // inventory_suppliers
        Schema::create('inventory_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('vat_number')->nullable();
            $table->integer('payment_terms_days')->default(30);
            $table->string('currency', 3)->default('BAM');
            $table->json('bank_details')->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
            $table->foreign('country_code')->references('code')->on('countries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_suppliers');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('fiscalization_log');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};