<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// db/schema.sql sekcija 10 "Directory & Marketplace (directory_listings, marketplace_items, reviews)"
return new class extends Migration
{
    public function up(): void
    {
        // directory_listings (public practice profiles)
        Schema::create('directory_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->enum('status', ['draft','published','suspended','archived'])->default('draft');
            $table->jsonb('display_name')->nullable(); // localized
            $table->jsonb('description')->nullable(); // localized
            $table->jsonb('services_offered')->nullable(); // service codes
            $table->jsonb('species_treated')->nullable(); // species codes
            $table->jsonb('specialties')->nullable();
            $table->jsonb('languages_spoken')->nullable();
            $table->jsonb('facilities')->nullable(); // equipment, rooms
            $table->jsonb('emergency_info')->nullable(); // {accepts_emergency, duty_hours, phone}
            $table->jsonb('payment_methods')->nullable();
            $table->jsonb('insurance_accepted')->nullable();
            $table->string('website')->nullable();
            $table->jsonb('social_links')->nullable();
            $table->jsonb('photos')->nullable();
            $table->jsonb('videos')->nullable();
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('rating_count')->default(0);
            $table->integer('view_count')->default(0);
            $table->integer('inquiry_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('featured_until')->nullable();
            $table->jsonb('seo')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'featured_until']);
            $table->index('slug');
        });

        // GIN indexes for JSONB columns
        DB::statement('CREATE INDEX directory_listings_species_treated_gin_index ON directory_listings USING GIN (species_treated jsonb_path_ops)');
        DB::statement('CREATE INDEX directory_listings_services_offered_gin_index ON directory_listings USING GIN (services_offered jsonb_path_ops)');
        DB::statement('CREATE INDEX directory_listings_specialties_gin_index ON directory_listings USING GIN (specialties jsonb_path_ops)');

        // directory_listing_locales
        Schema::create('directory_listing_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('directory_listing_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->jsonb('services_offered')->nullable();
            $table->jsonb('specialties')->nullable();
            $table->unique(['directory_listing_id', 'locale']);
        });

        // marketplace_items (products/services for sale)
        Schema::create('marketplace_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('directory_listing_id')->nullable()->constrained('directory_listings')->nullOnDelete();
            $table->string('type'); // 'product', 'service', 'package', 'subscription'
            $table->string('code', 50)->nullable(); // SKU
            $table->jsonb('name')->nullable(); // localized
            $table->jsonb('description')->nullable();
            $table->jsonb('category')->nullable(); // localized
            $table->jsonb('tags')->nullable();
            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('BAM');
            $table->decimal('vat_rate', 5, 2)->default(17.00);
            $table->jsonb('images')->nullable();
            $table->jsonb('attributes')->nullable(); // weight, size, dosage, etc.
            $table->boolean('requires_prescription')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('stock_quantity')->nullable();
            $table->integer('min_order_quantity')->default(1);
            $table->integer('max_order_quantity')->nullable();
            $table->jsonb('shipping_info')->nullable(); // {weight, dimensions, requires_cold_chain}
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
            $table->index(['directory_listing_id', 'is_active']);
            $table->index(['type', 'is_active']);
            $table->index('code');
        });

        // GIN indexes for JSONB columns in marketplace_items
        DB::statement('CREATE INDEX marketplace_items_tags_gin_index ON marketplace_items USING GIN (tags jsonb_path_ops)');
        DB::statement('CREATE INDEX marketplace_items_attributes_gin_index ON marketplace_items USING GIN (attributes jsonb_path_ops)');

        // marketplace_item_locales
        Schema::create('marketplace_item_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_item_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->unique(['marketplace_item_id', 'locale']);
        });

        // reviews
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('directory_listing_id')->nullable()->constrained('directory_listings')->nullOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->unsignedTinyInteger('rating'); // 1-5
            $table->text('comment')->nullable();
            $table->jsonb('ratings_breakdown')->nullable(); // {care: 5, communication: 4, facility: 5, value: 4}
            $table->enum('status', ['pending','published','rejected','flagged'])->default('pending');
            $table->boolean('is_verified')->default(false); // verified visit
            $table->boolean('is_anonymous')->default(false);
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['directory_listing_id', 'status']);
            $table->index(['owner_id', 'status']);
            $table->index(['rating', 'status']);
        });

        // review_helpful_votes
        Schema::create('review_helpful_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->boolean('is_helpful')->default(true);
            $table->timestamps();

            $table->unique(['review_id', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_helpful_votes');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('marketplace_item_locales');
        Schema::dropIfExists('marketplace_items');
        Schema::dropIfExists('directory_listing_locales');
        Schema::dropIfExists('directory_listings');
    }
};