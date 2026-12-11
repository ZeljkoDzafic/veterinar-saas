<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 005-owner-portal-livestock-samples: grla, zdravstveni dogadjaji stada, reproduktivni dogadjaji,
// uzorci/lab, uredjaji za push. Sve tenant tabele: FORCE RLS + fail-closed politika po ambulanti.
// Vlasnicke SELECT politike (aditivne, kao u 0031) vide samo redove vlastitog vlasnika; vlasnik
// ne mijenja nista osim vlastitih notifikacija (read_at) i vlastitih uredjaja.
return new class extends Migration
{
    private const TENANT_TABLES = ['herd_animals', 'herd_health_events', 'reproductive_events', 'lab_samples', 'owner_devices'];

    public function up(): void
    {
        Schema::create('herd_animals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_herd_id')->nullable()->constrained('farm_herds')->nullOnDelete();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->string('ear_tag'); // usna markica / identifikacioni broj
            $table->string('secondary_id')->nullable();
            $table->enum('sex', ['male', 'female', 'unknown'])->default('unknown');
            $table->date('birth_date')->nullable();
            $table->string('location')->nullable(); // staja, pasnjak, parcela
            $table->enum('status', ['active', 'sold', 'deceased'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'ear_tag']);
            $table->index(['organization_id', 'farm_id', 'status']);
        });

        Schema::create('herd_health_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_herd_id')->nullable()->constrained('farm_herds')->nullOnDelete();
            $table->foreignId('herd_animal_id')->nullable()->constrained('herd_animals')->nullOnDelete();
            $table->enum('event_type', ['vaccination', 'treatment', 'deworming', 'inspection']);
            $table->string('title');
            $table->string('product_name')->nullable();
            $table->timestamp('performed_at');
            $table->date('next_due_at')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('performed_by_name')->nullable(); // snapshot: vlasnik ne cita users
            $table->foreignId('withdrawal_confirmation_id')->nullable()->constrained('withdrawal_confirmations')->nullOnDelete();
            $table->text('notes')->nullable(); // izvjestaj o posjeti / pregledu
            $table->boolean('owner_visible')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'farm_id', 'performed_at']);
            $table->index(['organization_id', 'next_due_at']);
        });

        Schema::create('reproductive_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('herd_animal_id')->constrained('herd_animals')->cascadeOnDelete();
            $table->enum('event_type', ['insemination', 'pregnancy_check', 'calving', 'abortion']);
            $table->date('event_date');
            $table->date('expected_calving_date')->nullable(); // upisuje veterinar; sistem ne racuna
            $table->string('outcome')->nullable();
            $table->string('sire_info')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('owner_visible')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'farm_id', 'event_date']);
            $table->index(['organization_id', 'expected_calving_date']);
        });

        Schema::create('lab_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('farm_herd_id')->nullable()->constrained('farm_herds')->nullOnDelete();
            $table->foreignId('herd_animal_id')->nullable()->constrained('herd_animals')->nullOnDelete();
            $table->string('sample_code');
            $table->string('sample_type'); // krv, mlijeko, urin, bris, tkivo, ...
            $table->timestamp('collected_at');
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('collected_by_name')->nullable(); // snapshot: vlasnik ne cita users
            $table->json('tests_requested')->nullable();
            $table->enum('status', ['received', 'in_progress', 'sent_to_lab', 'completed', 'cancelled'])->default('received');
            $table->string('external_lab_name')->nullable();
            $table->timestamp('sent_to_lab_at')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->json('results')->nullable(); // [{name,value,unit,ref_low,ref_high,flag}]
            $table->foreignId('result_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->text('veterinarian_note')->nullable();
            $table->boolean('released_to_owner')->default(false); // vlasnik vidi tek kad veterinar oslobodi
            $table->timestamp('released_at')->nullable();
            $table->timestamp('owner_notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'sample_code']);
            $table->index(['organization_id', 'owner_id', 'status']);
            $table->index(['organization_id', 'collected_at']);
        });
        // Pravilo "uzorak mora imati predmet" (zivotinja/grlo/stado/gazdinstvo) cuva LabSample model, ne CHECK:
        // generisani tenant-izolacijski test puni redove iz information_schema i ne poznaje posebne CHECK-ove.

        Schema::create('owner_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->enum('platform', ['android', 'ios', 'web']);
            $table->text('token'); // push token; nikad u audit ni log
            $table->string('token_hash', 64);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['owner_id', 'token_hash']);
        });

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        foreach (self::TENANT_TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_org_isolation ON {$table}
                USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");
        }

        $own = 'app_current_owner_id()';
        $farms = "(SELECT f.id FROM farms f WHERE f.owner_id = {$own} AND f.deleted_at IS NULL)";
        $animals = '(SELECT app_current_owner_animal_ids())';
        $select = [
            'farms' => "owner_id = {$own} AND deleted_at IS NULL",
            'farm_herds' => "deleted_at IS NULL AND farm_id IN {$farms}",
            'herd_animals' => "deleted_at IS NULL AND farm_id IN {$farms}",
            'withdrawal_confirmations' => "farm_id IN {$farms}",
            'herd_health_events' => "deleted_at IS NULL AND owner_visible AND farm_id IN {$farms}",
            'reproductive_events' => "deleted_at IS NULL AND owner_visible AND farm_id IN {$farms}",
            'lab_samples' => "deleted_at IS NULL AND released_to_owner AND owner_id = {$own}",
            'owner_devices' => "owner_id = {$own}",
            'deworming' => "deleted_at IS NULL AND animal_id IN {$animals}",
            'vital_signs' => "animal_id IN {$animals}",
            'documents' => "deleted_at IS NULL AND visibility = 'owner' AND status = 'ready' AND owner_id = {$own}",
            'notifications' => "notifiable_type = 'App\\Models\\Owner' AND notifiable_id = {$own}",
        ];
        foreach ($select as $table => $using) {
            DB::statement("DROP POLICY IF EXISTS {$table}_owner_select ON {$table}");
            DB::statement("CREATE POLICY {$table}_owner_select ON {$table} FOR SELECT USING ({$using})");
        }

        // Vlasnik: vlastiti uredjaji za push (registracija / odjava) i oznaka procitano na vlastitim notifikacijama.
        DB::statement("CREATE POLICY owner_devices_owner_insert ON owner_devices FOR INSERT
            WITH CHECK (owner_id = {$own} AND organization_id = app_current_owner_org_id())");
        DB::statement("CREATE POLICY owner_devices_owner_update ON owner_devices FOR UPDATE
            USING (owner_id = {$own}) WITH CHECK (owner_id = {$own} AND organization_id = app_current_owner_org_id())");
        DB::statement("CREATE POLICY owner_devices_owner_delete ON owner_devices FOR DELETE USING (owner_id = {$own})");
        DB::statement('DROP POLICY IF EXISTS notifications_owner_update ON notifications');
        DB::statement("CREATE POLICY notifications_owner_update ON notifications FOR UPDATE
            USING (notifiable_type = 'App\\Models\\Owner' AND notifiable_id = {$own})
            WITH CHECK (notifiable_type = 'App\\Models\\Owner' AND notifiable_id = {$own} AND organization_id = app_current_owner_org_id())");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS notifications_owner_update ON notifications');
        foreach (['notifications', 'documents', 'vital_signs', 'deworming', 'withdrawal_confirmations', 'farm_herds', 'farms'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_owner_select ON {$table}");
        }
        foreach (array_reverse(self::TENANT_TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
