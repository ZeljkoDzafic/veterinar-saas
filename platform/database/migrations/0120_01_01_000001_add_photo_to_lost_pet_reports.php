<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// TB-13: optional photo of a lost pet. Only the storage path of the RE-ENCODED image is kept (EXIF/GPS and every other
// metadata are dropped by the re-encode, see LostPetPhotoService). The photo is removed when the report is closed.
// Behind `portal.lost_pets.photos_enabled` (off by default until O-7/O-8: moderation and legal review).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_pet_reports', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable();
            $table->timestamp('photo_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lost_pet_reports', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'photo_updated_at']);
        });
    }
};
