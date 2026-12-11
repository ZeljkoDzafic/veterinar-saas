<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 006-tender-groups-warehouses: tri nova statusa termina (Aneks 3, 2.5):
//  - slot_exceeded       probijen termin (zakazano vrijeme je isteklo, a pregled nije zavrsen),
//  - cancelled_justified opravdano otkazano (klijent otkazao uz opravdan razlog),
//  - cancelled_by_vet    otkazano od strane veterinara.
// Kolona je varchar + CHECK (Laravel enum), pa se mijenja samo CHECK; postojeci redovi su valjani.
return new class extends Migration
{
    private const OLD = ['requested', 'held', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'];

    private const NEW = ['slot_exceeded', 'cancelled_justified', 'cancelled_by_vet'];

    public function up(): void
    {
        $this->replaceCheck([...self::OLD, ...self::NEW]);
    }

    public function down(): void
    {
        // Novi statusi se vracaju na najblize stare znacenje prije nego sto se CHECK suzi.
        DB::statement("UPDATE appointments SET status = 'in_progress' WHERE status = 'slot_exceeded'");
        DB::statement("UPDATE appointments SET status = 'cancelled' WHERE status IN ('cancelled_justified', 'cancelled_by_vet')");
        $this->replaceCheck(self::OLD);
    }

    /** @param  list<string>  $statuses */
    private function replaceCheck(array $statuses): void
    {
        $list = implode(', ', array_map(fn (string $s) => "'{$s}'", $statuses));
        DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_status_check');
        DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_status_check CHECK (status::text IN ({$list}))");
    }
};
