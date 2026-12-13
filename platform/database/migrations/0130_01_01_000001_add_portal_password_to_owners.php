<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE owners ADD COLUMN portal_password_hash varchar(255)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE owners DROP COLUMN portal_password_hash');
    }
};
