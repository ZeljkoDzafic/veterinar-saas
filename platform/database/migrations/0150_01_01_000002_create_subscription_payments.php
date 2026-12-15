<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Interni model uplate PRETPLATE platforme koji ne zavisi od provajdera (manual | monri | stripe) + evidencija obradjenih webhook dogadjaja (idempotencija po
 * (driver, event_id), bez organization_id i bez licnih podataka). RLS: FORCE, politika po `app.current_organization_id`; platformski tokovi (potpisan
 * webhook, admin potvrda, podsjetnik) rade kroz SystemContext (BYPASSRLS uloga samo za taj poziv). Vidi docs/PAYMENTS.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE subscription_payments (
  id bigserial PRIMARY KEY,
  organization_id bigint NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  plan_code varchar(100) NOT NULL,
  period_months smallint NOT NULL DEFAULT 1 CHECK (period_months BETWEEN 1 AND 24),
  driver varchar(16) NOT NULL CHECK (driver IN ('manual', 'monri', 'stripe')),
  status varchar(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'failed', 'cancelled', 'refunded')),
  amount_minor bigint NOT NULL CHECK (amount_minor > 0),
  currency char(3) NOT NULL,
  reference_number varchar(40) NOT NULL UNIQUE,
  provider_reference varchar(120),
  due_on date,
  paid_at timestamptz,
  confirmed_by_user_id bigint REFERENCES users(id) ON DELETE SET NULL,
  confirmation_note text,
  last_reminded_at timestamptz,
  refunded_amount_minor bigint NOT NULL DEFAULT 0 CHECK (refunded_amount_minor >= 0),
  created_by_user_id bigint REFERENCES users(id) ON DELETE SET NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX subscription_payments_org_idx ON subscription_payments (organization_id, status);
CREATE INDEX subscription_payments_due_idx ON subscription_payments (driver, status, due_on);
-- Najvise jedan otvoren nalog po ambulanti: ponovni zahtjev vraca postojeci.
CREATE UNIQUE INDEX subscription_payments_one_pending_idx ON subscription_payments (organization_id) WHERE status = 'pending';

CREATE TABLE payment_webhook_events (
  id bigserial PRIMARY KEY,
  driver varchar(16) NOT NULL,
  event_id varchar(120) NOT NULL,
  payment_id bigint,
  outcome varchar(24) NOT NULL,
  received_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (driver, event_id)
);
SQL);

        $org = "NULLIF(current_setting('app.current_organization_id', true), '')::bigint";
        DB::statement('ALTER TABLE subscription_payments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscription_payments FORCE ROW LEVEL SECURITY');
        // Platformski admin (panel /platform, `app.is_platform_admin`) vidi i potvrdjuje uplate svih ambulanti; to NIJE klinicki podatak.
        $scope = "organization_id = {$org} OR current_setting('app.is_platform_admin', true) = 'on'";
        DB::statement("CREATE POLICY subscription_payments_org_isolation ON subscription_payments USING ({$scope}) WITH CHECK ({$scope})");
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS payment_webhook_events; DROP TABLE IF EXISTS subscription_payments;');
    }
};
