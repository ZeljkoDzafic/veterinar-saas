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
| `audit_partitions` | `audit_logs` je particionisan po mjesecu, postoje particije za tekući i sljedeći mjesec, `audit_logs_default` je prazan, aplikaciona rola nema pristup particijama |
| `staff_mfa` | u `production` je `STAFF_MFA_REQUIRED=true` |
| `sanctum_expiry` | Sanctum tokeni ističu |
| `fiscalization` | fail-closed; jurisdikcija uključena samo uz certifikat i produkcijski mod |
| `redis` | dostupan ako se koristi za queue/cache/session |

**Stanje (10. 12. 2026., poslije faze 2):** gate prolazi kad aplikacija radi kao `veterinar_app` (to dokazuje test `DeployCheckTest::gatePassesUnderTheUnprivilegedRuntimeRole`), a pada na vlasničkoj/superuser konekciji i bez MFA-a u produkciji. Produkcija i dalje ne postoji; poslije faze 3 N4, N5, N6, N11, N12, N13 su zatvoreni (`docs/AUDIT-2026-12.md` odjeljak 11). Ne zaobilaziti gate.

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
- **Hitni tok i direktorijum:** koordinate se ne čuvaju niti idu u URL: `POST /api/public/emergency/nearby` i `POST /api/public/practices/search` (tijelo), a `lat`/`lng` u query stringu daje 422. Drugi sloj je filtriranje access loga na proxy-ju ispred aplikacije (Traefik u Coolify-ju, Cloudflare): ne uključivati access log bez filtera koji briše `lat/lng/lon/latitude/longitude` iz query stringa te `Authorization` i `Cookie` zaglavlja (podešavanje infrastrukture, nije u kodu; zastarjeli `platform/docker/Caddyfile` za php-fpm je uklonjen, slika koristi zadani FrankenPHP Caddyfile koji ne piše access log).
- **Audit:** `audit_logs` je append-only i particionisan po mjesecu (A-13). Scheduler (kao `veterinar_app`, bez DDL prava) dnevno pokreće `php artisan audit:partitions` (`AUDIT_PARTITIONS_AHEAD`, zadano 3 mjeseca unaprijed); `deploy:check` pada ako sljedeći mjesec nema particiju ili je `audit_logs_default` neprazan (red je završio u njemu jer je mjesec zakasnio: premjestiti redove pa napraviti particiju). Retencija nikad ne briše: `AUDIT_RETENTION_MONTHS` (prazno = čuvati zauvijek; rok je pravna odluka, NEPOTVRĐEN) samo izvještava, a `audit:partitions --detach-expired` odvaja staru particiju (traži vlasničku konekciju `DB_MIGRATION_*`) i ostavlja je kao samostalnu tabelu za arhivu. Nikad ne dropovati particiju bez odluke. Brisanje organizacije je blokirano tabelom koja ne dozvoljava DELETE; koristi se soft delete.
- **Vlasnički portal (A-10):** OTP prijava izdaje Sanctum token koji pripada `owners` redu (`personal_access_tokens.tokenable_type = App\Models\Owner`) sa istekom (`SANCTUM_TOKEN_EXPIRATION_MINUTES`, zadano 30 dana). Portal zahtjev ne nosi organizacijski kontekst, samo `app.current_owner_id`; token osoblja ne radi na portalu. Prije produkcije odlučiti o OTP kontrolama (SMS trošak) i izboru ambulante kad isti telefon postoji u više (ADR-0016).
- **Staff API tokeni (A-15):** izdavati samo kroz `OrganizationTokens::issue()` (claim `org:<id>`, bez wildcard-a); svaka `auth:api` ruta mora nositi `token.org` (test to provjerava). `auth:sanctum` je zabranjen.
- **Pregled sistemske role:** svako novo korištenje `SystemContext::run` mora ući u `tests/Feature/TenantIsolation/SystemContextUsageTest.php` sa razlogom.
- **Šema:** `db/schema.sql` se generiše `scripts/dump-schema.sh > db/schema.sql` (pg_dump 17, bez vlasnika/privilegija, bez mjesečnih particija) i čuva zajedno sa migracijom; CI job `schema-drift` i `SchemaDriftTest` pucaju na razliku.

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
