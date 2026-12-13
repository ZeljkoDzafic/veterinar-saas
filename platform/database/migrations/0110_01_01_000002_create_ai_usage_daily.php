<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// E-04 / ADR-0017: daily AI note draft counters PER PRACTICE (limit and cost control). Counters only: no text, no
// animal, no owner, no user id. Tokens come from the provider response when present, otherwise they are an estimate
// (characters / 4). Tenant table: FORCE RLS + fail-closed org policy.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usage_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('requests')->default(0);
            $table->unsignedInteger('generated')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedBigInteger('input_chars')->default(0);
            $table->unsignedBigInteger('output_chars')->default(0);
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'day']);
        });

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        DB::statement('ALTER TABLE ai_usage_daily ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE ai_usage_daily FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY ai_usage_daily_org_isolation ON ai_usage_daily USING (organization_id = {$org}) WITH CHECK (organization_id = {$org})");
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_daily');
    }
};
