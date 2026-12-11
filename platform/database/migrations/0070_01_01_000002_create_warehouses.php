<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 006-tender-groups-warehouses: skladiste kao entitet (umjesto rooms u inventory_movements).
// Serija (batch) i rok trajanja ostaju na inventory_batches; serija sada zivi u jednom skladistu,
// a prenos izmedju skladista je par kretanja (-/+) sa istim transfer_ref. warehouse_id NULL znaci
// "zadano skladiste organizacije" (stari redovi), pa migracija ne dira postojece podatke.
// Tenant tabela: FORCE RLS + fail-closed politika; kompozitni FK (id, organization_id) onemogucava
// da serija ili kretanje pokazuju na skladiste druge organizacije.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            // central = centralno skladiste grupacije, pharmacy = apoteka, unit = ambulantno/pomocno skladiste
            $table->string('kind', 20)->default('unit');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['id', 'organization_id']);
            $table->index(['organization_id', 'kind', 'is_active']);
        });

        DB::statement("ALTER TABLE warehouses ADD CONSTRAINT warehouses_kind_check CHECK (kind IN ('central', 'pharmacy', 'unit'))");
        DB::statement('CREATE UNIQUE INDEX warehouses_org_code_unique ON warehouses (organization_id, code) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX warehouses_one_default_per_org ON warehouses (organization_id) WHERE is_default AND deleted_at IS NULL');

        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('inventory_item_id');
            $table->index(['organization_id', 'warehouse_id']);
        });
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('source_warehouse_id')->nullable()->after('destination_location_id');
            $table->unsignedBigInteger('destination_warehouse_id')->nullable()->after('source_warehouse_id');
            $table->uuid('transfer_ref')->nullable()->after('idempotency_key');
            $table->index(['organization_id', 'source_warehouse_id', 'occurred_at']);
            $table->index(['organization_id', 'destination_warehouse_id', 'occurred_at']);
            $table->index('transfer_ref');
        });

        foreach ([
            ['inventory_batches', 'inventory_batches_warehouse_fk', 'warehouse_id'],
            ['inventory_movements', 'inventory_movements_source_warehouse_fk', 'source_warehouse_id'],
            ['inventory_movements', 'inventory_movements_destination_warehouse_fk', 'destination_warehouse_id'],
        ] as [$table, $name, $column]) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name}
                FOREIGN KEY ({$column}, organization_id) REFERENCES warehouses (id, organization_id) ON DELETE RESTRICT");
        }

        // Ista serija moze postojati u vise skladista (prenos), ali jednom po skladistu.
        DB::statement('ALTER TABLE inventory_batches DROP CONSTRAINT IF EXISTS inventory_batches_organization_id_inventory_item_id_batch_number_unique');
        DB::statement('DROP INDEX IF EXISTS inventory_batches_organization_id_inventory_item_id_batch_number_unique');
        DB::statement('CREATE UNIQUE INDEX inventory_batches_org_item_batch_warehouse_unique
            ON inventory_batches (organization_id, inventory_item_id, batch_number, COALESCE(warehouse_id, 0))');

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        DB::statement('ALTER TABLE warehouses ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE warehouses FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY warehouses_org_isolation ON warehouses
            USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS inventory_batches_org_item_batch_warehouse_unique');
        DB::statement('ALTER TABLE inventory_batches ADD CONSTRAINT inventory_batches_organization_id_inventory_item_id_batch_number_unique
            UNIQUE (organization_id, inventory_item_id, batch_number)');
        DB::statement('ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS inventory_movements_destination_warehouse_fk');
        DB::statement('ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS inventory_movements_source_warehouse_fk');
        DB::statement('ALTER TABLE inventory_batches DROP CONSTRAINT IF EXISTS inventory_batches_warehouse_fk');

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn(['transfer_ref', 'destination_warehouse_id', 'source_warehouse_id']);
        });
        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->dropColumn('warehouse_id');
        });
        Schema::dropIfExists('warehouses');
    }
};
