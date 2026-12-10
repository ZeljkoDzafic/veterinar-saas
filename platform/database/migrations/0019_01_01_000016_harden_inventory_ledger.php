<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// VS-005 (003-integrated): ledger garancije —
// - negativna zaliha je nemoguća na DB nivou (CHECK quantity_remaining >= 0);
// - utrošak je idempotentan: isti idempotency ključ u istoj ordinaciji može
//   nastati najviše jednom (retry nakon timeouta ne duplira posljedicu).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE inventory_batches DROP CONSTRAINT IF EXISTS inventory_batches_quantity_remaining_non_negative');
        DB::statement('
            ALTER TABLE inventory_batches
            ADD CONSTRAINT inventory_batches_quantity_remaining_non_negative
            CHECK (quantity_remaining >= 0)
        ');

        Schema::table('inventory_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_movements', 'idempotency_key')) {
                $table->string('idempotency_key', 100)->nullable();
            }
        });

        DB::statement('
            CREATE UNIQUE INDEX inventory_movements_idempotency_unique
            ON inventory_movements (organization_id, idempotency_key)
            WHERE idempotency_key IS NOT NULL
        ');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS inventory_movements_idempotency_unique');

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn('idempotency_key');
        });

        DB::statement('ALTER TABLE inventory_batches DROP CONSTRAINT IF EXISTS inventory_batches_quantity_remaining_non_negative');
    }
};
