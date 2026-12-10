# Deployment i release gate

> Preporuka za ljudski pregled, ne definitivan zaključak. Produkcija za Moj Veterinar (mojveterinar.net) **ne postoji**; ovaj dokument opisuje kapiju koju kod mora proći prije prvog deploya.

## Release gate: `php artisan deploy:check`

Komanda vraća izlazni kod 1 ako bilo koja provjera padne. Pokreće se u produkcijskom kontejneru poslije `migrate --force` i prije prebacivanja saobraćaja:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan deploy:check
```

| Provjera | Zahtjev |
|---|---|
| `app_key` | `APP_KEY` postavljen |
| `app_config` | u `production` je `APP_DEBUG=false` |
| `locale` | zadani jezik `sr` (srpska latinica), nikad ćirilica |
| `database_role` | DB rola nije SUPERUSER ni BYPASSRLS (inače se RLS zaobilazi) |
| `system_role` | `veterinar_system` postoji, NOLOGIN, i aplikaciona rola može `SET ROLE` na nju (samo kroz `SystemContext`) |
| `tenant_rls` | svaka tabela sa `organization_id` ima RLS |
| `rls_forced` | `FORCE ROW LEVEL SECURITY` na svakoj RLS tabeli |
| `rls_policies` | svaka RLS tabela ima barem jednu politiku (inače je nečitljiva) |
| `audit_table` | tabela `audit_logs` postoji |
| `audit_append_only` | trigger `audit_logs_append_only` postoji i aplikaciona rola nema UPDATE/DELETE na `audit_logs` |
| `staff_mfa` | u `production` je `STAFF_MFA_REQUIRED=true` |
| `sanctum_expiry` | Sanctum tokeni ističu |
| `fiscalization` | fail-closed; jurisdikcija uključena samo uz certifikat i produkcijski mod |
| `redis` | dostupan ako se koristi za queue/cache/session |

**Stanje (10. 12. 2026., poslije faze 2):** gate prolazi kad aplikacija radi kao `veterinar_app` (to dokazuje test `DeployCheckTest::gatePassesUnderTheUnprivilegedRuntimeRole`), a pada na vlasničkoj/superuser konekciji i bez MFA-a u produkciji. Produkcija i dalje ne postoji; preostale otvorene stavke su u `docs/AUDIT-2026-12.md` odjeljak 10 (N4, N5, N6, N11, N12). Ne zaobilaziti gate.

## Uloge baze podataka (obavezno prije prve migracije)

| Rola | Svrha |
|---|---|
| `veterinar` (vlasnik) | Vlasnik šeme. Koristi je **samo** `migrate --database=pgsql_migration` i seederi (`DB_MIGRATION_*`). Aplikacija je ne koristi. |
| `veterinar_app` | Runtime rola aplikacije (`DB_USERNAME`): NOSUPERUSER, NOBYPASSRLS. RLS (FORCE) važi i za nju. Nema UPDATE/DELETE/TRUNCATE na `audit_logs` i `consent_audit_log`. |
| `veterinar_system` | NOLOGIN, BYPASSRLS. `veterinar_app` je član bez nasljeđivanja (`SET ROLE`). Koristi se samo kroz `App\Support\Tenancy\SystemContext` (javni direktorijum, javni hitni unos, scheduler/outbox, webhookovi nakon provjere potpisa, pretraga identiteta pri prijavi). Svako novo korištenje traži pregled. |

Priprema (jednom, kao superuser; lozinku ne upisivati u repo):

```bash
psql "$ADMIN_DATABASE_URL" -v app_password="$(openssl rand -hex 24)" -f db/bootstrap.sql
php artisan migrate --force --database=pgsql_migration   # kao vlasnik
php artisan deploy:check                                  # kao veterinar_app
```

Migracija `0025` pravi role ako fale (dev/test) i uvijek daje grantove. Postojeći dev volumen: pokreni `db/bootstrap.sql` ručno jednom. Lokalno je zadano da aplikacija radi kao vlasnik (RLS zaobiđen); RLS-vjerni režim je opisan u `platform/.env.example`. Testovi uvijek dokazuju RLS pod `veterinar_app`.

## Kontrole koje produkcija mora imati (faza 2)
- **MFA osoblja:** `STAFF_MFA_REQUIRED=true` (zadano u produkciji). Email kod ide SMTP-om; **ne koristiti `MAIL_MAILER=log`** jer upisuje kod u log. Opcioni TOTP se uključuje na `/mfa/totp`.
- **Webhookovi:** tajne `STRIPE_WEBHOOK_SECRET`, `PAYPAL_WEBHOOK_ID/CLIENT_ID/CLIENT_SECRET`, `WHATSAPP_APP_SECRET/VERIFY_TOKEN`, `VIBER_AUTH_TOKEN`, `SMS_WEBHOOK_SECRET`. Dok tajna nije postavljena, endpoint odgovara 503 (fail-closed). Shema potpisa za SMS provajdera je NEPOTVRĐENA.
- **SMS (portal OTP):** `SMS_DRIVER=infobip` + `INFOBIP_*` (shema API-ja NEPOTVRĐENA); bez provajdera `SendOtpSms` pada (korisnik ne dobija kod).
- **Hitni tok:** koordinate se ne čuvaju; ne logirati query stringove `/api/public/emergency/nearby` i `/api/public/practices` u proxy logu (otvoreno N6).
- **Audit:** `audit_logs` je append-only; nije particionisan (N12). Brisanje organizacije je blokirano tabelom koja ne dozvoljava DELETE; koristi se soft delete.

## Okruženje
- Referenca: `platform/.env.production.example`. Tajne idu samo kroz secrets manager (Coolify), nikad u repo; CI pokreće gitleaks.
- `APP_TIMEZONE=UTC` u produkciji, `APP_LOCALE=sr`.
- Fiskalizacija: sve `FISCALIZATION_*_ENABLED` ostaju `false` dok vlasnik ne potvrdi sandbox i certifikat. Regulatorni zahtjevi po državi su NEPOTVRĐENI.
- Hitni brojevi u `config/emergency.php` su NEPOTVRĐENI; provjeriti po državi prije puštanja.

## Redoslijed izdanja
1. CI zelen (Pint, PHPStan, testovi, gitleaks).
2. Build slike, `migrate --force --database=pgsql_migration` (jednokratni servis u `docker-compose.prod.yml`, vlasnička konekcija).
3. `deploy:check` mora proći.
4. Smoke: `/up`, `/practice/login`, `/api/public/emergency-numbers`.
5. Rollback: prethodna slika; migracije su aditivne (destruktivne traže ADR). Izuzetak: `0028` briše `owners.latitude/longitude/geocode_*` po pravilu 6 AGENTS-a (nepovratno, podaci se ne čuvaju).

## Poznata ograničenja
GitHub Actions možda ne radi (billing); lokalna verifikacija: Docker PHP 8.4 + PostgreSQL 17, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `php artisan test`.
