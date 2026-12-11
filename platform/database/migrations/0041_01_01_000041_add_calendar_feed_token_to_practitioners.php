<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// ICS feed of a practitioner's own calendar (subscribed from a phone/desktop calendar app). The feed
// URL carries a random token; only its SHA-256 is stored, so a database read never yields a working
// link. Rotating the token revokes the old URL.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE practitioners ADD COLUMN calendar_feed_token_hash char(64) NULL');
        DB::statement('ALTER TABLE practitioners ADD COLUMN calendar_feed_rotated_at timestamp(0) NULL');
        DB::statement('CREATE UNIQUE INDEX practitioners_calendar_feed_token_hash_idx ON practitioners (calendar_feed_token_hash) WHERE calendar_feed_token_hash IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS practitioners_calendar_feed_token_hash_idx');
        DB::statement('ALTER TABLE practitioners DROP COLUMN IF EXISTS calendar_feed_rotated_at');
        DB::statement('ALTER TABLE practitioners DROP COLUMN IF EXISTS calendar_feed_token_hash');
    }
};
