<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Brisanje i izvoz naloga vlasnika (port iz dental-saas PX-31, prilagođen: grace period, javni zahtjev).
//
// `owner_account_requests` NIJE tenant tabela: vlasnik je red u `owners` po ambulanti, a zahtjev
// se odnosi na sve ambulante gdje postoji ta adresa. Zato nema organization_id (ni RLS politike) i
// namjerno ne sadrži lične podatke: čuva se samo HMAC adrese (dedup/rate limit), heš jednokratnog
// tokena i šifrovana adresa koja se briše (NULL) čim se zahtjev izvrši, otkaže ili istekne.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_account_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16); // delete | export
            $table->char('email_hash', 64);
            $table->text('email_encrypted')->nullable();
            $table->char('token_hash', 64)->nullable()->unique();
            $table->string('status', 16)->default('pending'); // pending|scheduled|blocked|executed|cancelled|expired
            $table->string('blocked_reason', 64)->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('result')->nullable(); // samo brojači, bez ličnih podataka
            $table->timestamps();

            $table->index(['status', 'scheduled_for']);
            $table->index(['email_hash', 'kind', 'status']);
        });

        DB::statement("ALTER TABLE owner_account_requests ADD CONSTRAINT owner_account_requests_kind_check CHECK (kind IN ('delete', 'export'))");
        DB::statement("ALTER TABLE owner_account_requests ADD CONSTRAINT owner_account_requests_status_check CHECK (status IN ('pending', 'scheduled', 'blocked', 'executed', 'cancelled', 'expired'))");

        // Minimalan zapis ostaje: red u `owners` se ne briše (klinički zapis ga referencira), ali dobija oznaku.
        Schema::table('owners', function (Blueprint $table) {
            $table->timestamp('anonymized_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->dropColumn('anonymized_at');
        });

        Schema::dropIfExists('owner_account_requests');
    }
};
