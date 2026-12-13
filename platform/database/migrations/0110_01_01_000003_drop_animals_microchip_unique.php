<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// E-05: `animals.microchip` had a GLOBAL unique constraint (migration 0005) that contradicts the documented decision
// (D-04: uniqueness across practices is NOT enforced; a duplicate chip is a warning, not a block) and is wrong for a
// multi-tenant system:
//  - the unique violation tells a practice that ANOTHER practice has this chip (cross-tenant existence leak under RLS),
//  - it blocks a legitimate registration when an animal changes practice, or when a chip was entered twice by mistake
//    and a human has to decide (that is exactly what the duplicate warning is for),
//  - soft-deleted animals kept the number reserved forever.
// The non-unique btree index `animals_microchip_index` stays: it serves lookups (own practice, sister-unit warning,
// public "found pet" lookup of active lost-pet reports).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE animals DROP CONSTRAINT IF EXISTS animals_microchip_unique');
    }

    public function down(): void
    {
        // Re-adding fails if duplicates exist by now; that is intended: resolve them first.
        DB::statement('ALTER TABLE animals ADD CONSTRAINT animals_microchip_unique UNIQUE (microchip)');
    }
};
