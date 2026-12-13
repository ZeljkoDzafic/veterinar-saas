<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// TG-09 (006-tender-groups-warehouses): prenos zalihe između ORGANIZACIJA iste grupacije kao otprema
// (pošiljalac) + potvrda prijema (primalac). Jedan red je jedna otprema; njegov životni ciklus je
//   shipped -> received | rejected (primalac)      shipped -> cancelled (pošiljalac)      rejected -> returned (pošiljalac)
// Pošiljalac je vlasnik reda (`organization_id`), primalac ga vidi i jedini može potvrditi prijem.
// Zaliha pošiljaoca se umanjuje pri otpremi i ulazi u zalihu primaoca tek pri potvrdi prijema; nijedna
// strana nikad ne piše u tuđe tabele zaliha (svaka strana piše samo u svom kontekstu).
//
// RLS (FORCE): SELECT/UPDATE vide pošiljalac i primalac, INSERT samo pošiljalac, DELETE niko. Prelaz
// stanja i nepromjenjivost sadržaja otpreme čuva okidač `stock_transfers_guard` (RLS ne zna za kolone),
// a jedinstven red + `UPDATE ... WHERE status = 'shipped'` rješava utrku "prijem naspram otkazivanja".
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); // pošiljalac
            $table->unsignedBigInteger('receiver_organization_id');
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('source_warehouse_id');
            $table->string('status', 20)->default('shipped');
            $table->jsonb('lines')->default('[]'); // snimak stavki u trenutku otpreme (artikal, serija, rok, količina)
            $table->text('note')->nullable();
            $table->foreignId('shipped_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('shipped_at');
            $table->unsignedBigInteger('destination_warehouse_id')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('received_at')->nullable();
            $table->jsonb('receipt')->nullable(); // po stavci: poslato / primljeno
            $table->text('receipt_note')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('closed_at')->nullable(); // otkazivanje ili povrat zalihe pošiljaocu
            $table->timestamps();

            $table->unique(['id', 'organization_id']);
            $table->index(['organization_id', 'status', 'shipped_at']);
            $table->index(['receiver_organization_id', 'status', 'shipped_at']);
        });

        DB::statement("ALTER TABLE stock_transfers ADD CONSTRAINT stock_transfers_status_check CHECK (status IN ('shipped', 'received', 'rejected', 'cancelled', 'returned'))");
        DB::statement('ALTER TABLE stock_transfers ADD CONSTRAINT stock_transfers_parties_differ CHECK (organization_id <> receiver_organization_id)');
        DB::statement("ALTER TABLE stock_transfers ADD CONSTRAINT stock_transfers_lines_check CHECK (jsonb_typeof(lines) = 'array')");
        DB::statement('ALTER TABLE stock_transfers ADD CONSTRAINT stock_transfers_receiver_fk FOREIGN KEY (receiver_organization_id) REFERENCES organizations (id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE stock_transfers ADD CONSTRAINT stock_transfers_source_warehouse_fk
            FOREIGN KEY (source_warehouse_id, organization_id) REFERENCES warehouses (id, organization_id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE stock_transfers ADD CONSTRAINT stock_transfers_destination_warehouse_fk
            FOREIGN KEY (destination_warehouse_id, receiver_organization_id) REFERENCES warehouses (id, organization_id) ON DELETE RESTRICT');

        DB::statement("CREATE OR REPLACE FUNCTION stock_transfers_guard() RETURNS trigger LANGUAGE plpgsql AS \$\$
DECLARE
    cur bigint := NULLIF(current_setting('app.current_organization_id', true), '')::bigint;
BEGIN
    IF NEW IS NOT DISTINCT FROM OLD THEN
        RETURN NEW;
    END IF;

    -- sadržaj otpreme se nikad ne mijenja
    IF NEW.organization_id IS DISTINCT FROM OLD.organization_id
        OR NEW.receiver_organization_id IS DISTINCT FROM OLD.receiver_organization_id
        OR NEW.reference IS DISTINCT FROM OLD.reference
        OR NEW.source_warehouse_id IS DISTINCT FROM OLD.source_warehouse_id
        OR NEW.lines IS DISTINCT FROM OLD.lines
        OR NEW.note IS DISTINCT FROM OLD.note
        OR NEW.shipped_by IS DISTINCT FROM OLD.shipped_by
        OR NEW.shipped_at IS DISTINCT FROM OLD.shipped_at THEN
        RAISE EXCEPTION 'stock_transfers: shipment content is immutable' USING ERRCODE = '42501';
    END IF;

    IF cur IS NOT NULL AND cur = OLD.receiver_organization_id THEN
        -- primalac: samo potvrda ili odbijanje otpreme koja je u toku; ne dira polja pošiljaoca
        IF OLD.status <> 'shipped' OR NEW.status NOT IN ('received', 'rejected')
            OR NEW.closed_by IS DISTINCT FROM OLD.closed_by OR NEW.closed_at IS DISTINCT FROM OLD.closed_at THEN
            RAISE EXCEPTION 'stock_transfers: receiver may only receive or reject a shipped transfer' USING ERRCODE = '42501';
        END IF;
    ELSIF cur IS NOT NULL AND cur = OLD.organization_id THEN
        -- pošiljalac: otkazivanje otpreme u toku ili povrat odbijene; ne dira potvrdu prijema
        IF NOT ((OLD.status = 'shipped' AND NEW.status = 'cancelled') OR (OLD.status = 'rejected' AND NEW.status = 'returned'))
            OR NEW.destination_warehouse_id IS DISTINCT FROM OLD.destination_warehouse_id
            OR NEW.received_by IS DISTINCT FROM OLD.received_by
            OR NEW.received_at IS DISTINCT FROM OLD.received_at
            OR NEW.receipt IS DISTINCT FROM OLD.receipt
            OR NEW.receipt_note IS DISTINCT FROM OLD.receipt_note THEN
            RAISE EXCEPTION 'stock_transfers: sender may only cancel a shipped transfer or take back a rejected one' USING ERRCODE = '42501';
        END IF;
    ELSE
        RAISE EXCEPTION 'stock_transfers: update outside a party context' USING ERRCODE = '42501';
    END IF;

    RETURN NEW;
END;
\$\$");
        DB::statement('CREATE TRIGGER stock_transfers_guard BEFORE UPDATE ON stock_transfers FOR EACH ROW EXECUTE FUNCTION stock_transfers_guard()');

        $cur = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        DB::statement('ALTER TABLE stock_transfers ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE stock_transfers FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY stock_transfers_party_select ON stock_transfers FOR SELECT
            USING (organization_id = {$cur} OR receiver_organization_id = {$cur})");
        DB::statement("CREATE POLICY stock_transfers_sender_insert ON stock_transfers FOR INSERT
            WITH CHECK (organization_id = {$cur})");
        DB::statement("CREATE POLICY stock_transfers_party_update ON stock_transfers FOR UPDATE
            USING (organization_id = {$cur} OR receiver_organization_id = {$cur})
            WITH CHECK (organization_id = {$cur} OR receiver_organization_id = {$cur})");
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS stock_transfers_guard ON stock_transfers');
        DB::statement('DROP FUNCTION IF EXISTS stock_transfers_guard()');
        Schema::dropIfExists('stock_transfers');
    }
};
