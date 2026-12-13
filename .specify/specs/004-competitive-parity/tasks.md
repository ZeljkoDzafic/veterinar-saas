# Zadaci 004

Oznaka `[x]` tek kad verify prođe. Jedan zadatak po sesiji (AGENTS.md). FAZA 1 su zadaci iz grane `chore/audit-and-parity`.

## FAZA 1 (ova grana)
- [x] F1-01 Audit (docs/AUDIT-2026-12.md)
- [x] F1-02 Konkurencija i plan pariteta (docs/PARITY-PLAN.md)
- [x] F1-03 Spec 004
- [x] F1-04 CI popravak (putanje, gitleaks), Pint i PHPStan zeleni
- [x] F1-05 `deploy:check` kao klasa koja puca + docs/DEPLOYMENT.md
- [x] F1-06 Testovi: container bindings, RLS inventory (dokumentuje 2 poznata izuzetka), duple registracije listenera
- [x] F1-07 Srpska latinica zadana + SetUiLocale + test
- [x] F1-08 Ispravka ruta (`/`, `/dashboard`), Kernel zaostaci
- [x] F1-09 CHANGELOG
- [x] F1-10 Brend (Moj Veterinar): wordmark, tema, PWA, email, lang

## FAZA 2 (jaki model gdje je označeno)
### PK-A Sigurnosna osnova (JAK MODEL)
- [x] A-01 Tenant iz članstva; zaglavlje X-Organization-ID se ne koristi za izbor (neslaganje = uniforman 404) + test A/B (`TenantResolutionTest`)
- [x] A-02 RLS aktivacija: set_config po zahtjevu/job-u/komandi, FORCE, fail-closed, rola `veterinar_app` + `veterinar_system` (`db/bootstrap.sql`, 0025), RLS za `memberships`, `organization_locales`, dječje tabele; test pod neprivilegovanom ulogom; `deploy:check` prolazi uz pravu ulogu
- [x] A-03 Audit servis (`app/Support/Audit`), append-only trigger + TRUNCATE + privilegije, čitanje i izmjene, test upisa
- [x] A-04 MFA za osoblje (email kod + opcioni TOTP, `auth.staff_mfa.required`, obavezno u produkciji); Sanctum expiration/throttle iz faze 1
- [x] A-05 Hitni tok: token umjesto rednog ID-a, bez animal_id/owner_id od anonimnog, bez lat/lng u queue-u/bazi, throttle
- [x] A-06 Portal OTP izvan auth:sanctum, hash, istek, broj pokušaja, throttle, `SendOtpSms` job (fail-closed)
- [x] A-07 `platform_admin` bez implicitnog kliničkog pristupa (bez `Gate::before`, platform scope bez kliničkih tabela)
- [x] A-08 Webhook potpisi (Stripe, PayPal, Viber, WhatsApp, SMS); SMS shema NEPOTVRĐENA
- [x] A-09 Ukloniti lat/lng kolone vlasnika/životinje (migracija 0028); `db/schema.sql` još nije regenerisan (N11)
### PK-A2 Ostatak sigurnosne osnove (otkriveno u fazi 2, vidi audit odjeljak 10)
- [x] A-10 Vlasnički portal: ispravan guard/token (owner), vlastiti RLS kontekst vlasnika, ispravke `RecordsController`/`ConsentController` (N4) — ADR-0016, migracija 0031, `PortalUnderRlsTest` (grana `feature/phase3`)
- [x] A-11 Anonimno zakazivanje bez tuđeg `animal_id`/`owner_id` (nova evidencija, termin `requested`) (N5) — `PublicBookingTrustTest`. Zakazivanje za postojeće klijente kroz portal NIJE izgrađeno
- [x] A-12 Koordinate samo u POST tijelu (`/public/practices/search`, `/public/emergency/nearby`), 422 za URL; Caddy scrubbing NEPROVJEREN (N6)
- [x] A-13 `audit_logs` particionisanje (0032), `audit:partitions`, `deploy:check`; retencija samo izvještava/detachuje, rok NEPOTVRĐEN (N12)
- [x] A-14 Regenerisan `db/schema.sql` (`scripts/dump-schema.sh`), `SchemaDriftTest`, CI job `schema-drift` (N11); CI job nije izvršen na GitHubu
- [x] A-15 Sanctum tokeni vezani za organizaciju (`OrganizationTokens`, `token.org`) i vlasnika (`portal.owner`); javni direktorijum/hitno pod RLS-om pregledani (`SystemContextUsageTest`, `PublicDirectoryUnderRlsTest`); `EmergencyDutyShift` cast ispravljen; N13 jobovi (S7 ostatak)

### PK-B
- [x] B-01 Fiskalni sloj fail-closed + neutralna stavka "Usluga" (konfiguracija i servis u fazi 1; job `FiscalizeInvoice` fail-closed u fazi 3)
- [x] B-02 Scheduler: sve planirane komande postoje i zakazane su (`inventory:check-stock`, `emergency:cleanup`, `fiscalization:retry-failed` fail-closed), `SchedulerTest`
- [x] B-03 ADR: usklađivanje stack-a (11/3.3 naspram 12/4): `docs/architecture/adr/ADR-0014-uskladjivanje-stacka.md` (IZVRŠENO: Laravel 12 / Filament 4, vidi ADR)
- [x] B-04 `tests/Feature` tenant-isolation suite (DB + HTTP/panel), schema-driven `TenantRowFactory`, test inventara tabela
### PK-D
- [ ] D-01 EntitlementService i planovi
- [x] D-02 Kaskada podsjetnika (`AppointmentReminderService`, `appointments:send-reminders` svakih 15 min, prozori 24 h i 2 h, jedan podsjetnik po prozoru, saglasnost po kanalu u `owners.preferences.consent_channels`: mail dozvoljen osim ako odbijen, SMS tek uz izričit pristanak; push/WhatsApp pošiljaoci nisu spojeni), `AppointmentReminderTest`
- [x] D-03 Booking limiti (`BookingLimits`, `config/booking.php`, prepisivo po ambulanti u `organizations.settings.booking`), samootkazivanje i ICS (faza 4/R-03), lista čekanja (`WaitlistService`: javni upis `POST /public/{slug}/booking/waitlist`, ponuda oslobođenog termina na otkazivanje, istek ponude `waitlist:process` i prosljeđivanje sljedećem; termin se NE rezerviše ponudom). Nema UI-a za osoblje (Filament stranica liste čekanja nije građena). Test `BookingLimitsAndWaitlistTest`
- [x] D-04 Kartoni: mikročip ISO 15 cifara (validacija + normalizacija u formi), alergije (`animal_allergies`) i historija težine (`animal_weights`, nove RLS tabele + owner SELECT politike, migracija 0040, `db/schema.sql` regenerisan na PG17, `tenant-tables.php` ažuriran), prijenos vlasništva unutar ambulante (`AnimalChartService::transferOwnership`, audit; na drugu ambulantu samo kroz saglasnost), Filament relation manageri, portal prikazuje alergije/težinu. Pasoš, više vlasnika (`owner_animal`) i prilozi (`documents`) već postojali. Jedinstvenost mikročipa među ambulantama NIJE nametnuta (odluka: pravno/registar)
- [~] D-05 Receptura i lijekovi (NEPOTVRĐENO regulatorno): zalihe na računu GOTOVE (`InvoiceMedicationService`: FEFO utrošak uz račun, povrat pri uklanjanju stavke, kontrolisane supstance odbijene, samo nacrt računa, Filament akcija "Dodaj lijek sa zalihe", `InvoiceMedicationTest`; `sale_price` se tretira kao neto, NEPOTVRĐENO); receptura i kontrola izdavanja ostaju ODLUKA (regulatorno)
- [x] D-06 Brisanje naloga, izvoz, retention dry-run (grana `feature/port-from-dental`: PD-01, PD-05)
- [~] D-07 Android/PWA hardening; Flutter `flutter create`, analyze, test: GOTOVO (analyze --fatal-infos čist, 7 testova, CI job `mobile`); `apiBaseUrl` poravnat sa rutama samo za koordinate i saglasnosti (mobilni klijent još poziva rute kojih nema, P7); PWA hardening i Android build NISU rađeni
### PK-E
- [~] E-01 Farme i terenske posjete (grla, zdravstveni/reproduktivni događaji, karenca u portalu: spec 005; terenske posjete kao poseban tok nisu)
- [ ] E-02 Depoziti i paketi
- [x] E-03 (faza 5: RLS politika "primalac vidi saglasnosti upućene sebi" u migraciji 0043, `sharedWith()` je jedan upit, Filament stranica `Podijeljeni kartoni` sa politikom za org_admin/veterinarian i čitanjem kroz `SharedRecordReader`, `SharedRecordsPageTest`) ranije: (servis, čitač, istek, opoziv i audit u PD-03; portal endpoint za davanje/opoziv GOTOV u fazi 3; Policy primaoca, RLS politika "primalac vidi saglasnosti upućene sebi" i UI još ne)
- [ ] E-04 AI nacrt (nikad dijagnoza)
- [ ] E-05 BUDUĆE: registar/čipovi

## FAZA 3 — port iz dental-saas (grana `feature/port-from-dental`)

Izvor i tabela statusa: [docs/PORT-FROM-DENTAL.md](../../../docs/PORT-FROM-DENTAL.md). Ne dira tenant middleware, RLS politike/uloge, audit servis, auth/MFA, hitni tok, OTP, `platform_admin` ni webhook potpise (to je `feature/security-p0`). Migracije 0017_01_01_000030..32. Verifikovano: Pint i PHPUnit u kontejneru (PHP 8.4, PostgreSQL 17); PHPStan i Flutter vidi CHANGELOG.

- [x] PD-01 Brisanje i izvoz naloga vlasnika: javni zahtjev sa istim odgovorom za svaku adresu, jednokratan potpisan link koji izvršava tek POST, grace period (`PRIVACY_DELETION_GRACE_DAYS`, zadano 14), anonimizacija uz minimalan zapis, nadolazeći termin blokira (ne otkazuje tiho), izvoz JSON kroz sve ambulante, `owners:process-account-requests` dnevno. Pravni tekst i rok grace perioda NEPOTVRĐENI.
- [x] PD-02 Marketinški pristanak (`marketing_consents`, RLS, opoziv, verzija teksta, audit) + rođendanske čestitke za ljubimce (`animals:birthday-greetings`) i recall (`animals:recall-invites`: kontrola i revakcinacija) samo uz pristanak, samo e-poštom (jedini kanal koji šalje), odjava jednim klikom (potpisan link, POST), Filament akcija na vlasniku. Pristanak kroz vlasnički portal: GOTOV u fazi 3 (`/portal/marketing-consents`, verzija teksta). Otvoreno: kaskada SMS/Viber/WhatsApp (čeka kanale), rođendan VLASNIKA (šema nema datum rođenja), pravni tekst pristanka.
- [~] PD-03 Dijeljenje kartona između ambulanti uz saglasnost: `ConsentSharingService` (mapirano na `consents`, jedan red po kategoriji, istek obavezan, opoziv, `consents:expire-shares`) i `SharedRecordReader` (provjera pri SVAKOM čitanju, audit u obje ambulante). TODO nakon sigurnosne grane: (a) Policy ko u primaocu smije čitati, (b) portal endpoint za davanje/opoziv — GOTOVO u fazi 3 (`POST /portal/animals/{id}/shares`, `POST /portal/consents/{id}/revoke`), (c) RLS politika "primalac vidi saglasnosti upućene sebi" pa `sharedWith()` postaje jedan upit, (d) UI.
- [~] PD-04 API ključevi po ambulanti (`api_keys`, RLS, hash, dozvole, istek, rotacija sa grace periodom, opoziv, audit bez tajne, rate limit po ključu), integracioni API (`/api/integration/practice|appointments`), Filament stranica za org_admin, ugovor `openapi.yaml` proširen (javne, booking, portal, integracione rute) + test "ruta mora biti u ugovoru" (i obrnuto, `x-status: planned`), javni `/api-docs`. TODO: kad sigurnosna grana definiše hitni ugovor (A-05), ukloniti izuzetak `public/emergency` iz `OpenApiContractTest`; kad se uvede tenant iz članstva, `ApiKeys` stranica čita istu apstrakciju (`TenantContext::getTenantId`). Spoj sa auth granom: `routes/api.php` ima jednu `require` liniju na kraju.
- [x] PD-05 Retention review/report (dry-run, nikad ne briše) + pregled za platform admina; test da brisanje naloga i retention ne konfliktuju. Rokovi po državi NEPOTVRĐENI.
- [~] PD-06 (faza 5: Filament stranica `Obrasci i izvještaji` + XLSX izvoz po uzoru na dental, `StatutoryXlsxTest`; službeni obrasci i dalje NEPOTVRĐENI) Okvir statutornih izvještaja (registar šablona, validator, agregati, CSV `reports:statutory`, NEPOTVRĐENO oznaka). Nema potvrđenih obrazaca; `vet-evidence-placeholder` je samo mjesto za polja. Filament stranica nije građena.
- [x] PD-07 Imenik: ulazi ograničeni (`per_page` je bio neograničen), LIKE džokeri, `radius_km` po ugovoru, filter `emergency` = dežurna sada (uključuje noćne smjene), `on_duty_now`, `no-store`, test da koordinate ne idu u log/queue. Hitno rutiranje (`/emergency/nearby`, token, koordinate u queue-u) ostaje u sigurnosnoj grani.
- [~] PD-08 Flutter / Android hardening: vidi sekciju Mobile u CHANGELOG-u.
- [x] PD-09 `OrganizationRunner` čita listu ambulanti kroz `SystemContext` (faza 3), više ne preko `DB_MIGRATION_CONNECTION`.

## FAZA 4 — preostali kodni zadaci (grana `feat/remaining-code-tasks`)

Urađeno (testovi zeleni, Pint i PHPStan čisti; Flutter NIJE verifikovan):
- [x] R-01 B-02 scheduler (vidi gore).
- [x] R-02 ADR-0016 zaštite iza zastavice: `config/portal.php` (`PORTAL_OTP_REQUIRE_PRACTICE`, `PORTAL_OTP_DAILY_LIMIT`), dopuna u ADR-u.
- [x] R-03 P7 rute za mobilni klijent: `GET /portal/appointments`, `POST /portal/appointments/{id}/cancel` (samootkazivanje, `PORTAL_CANCEL_MIN_HOURS`, bez novih RLS politika; upis u sistemskoj ulozi nakon provjere vlasništva, izuzetak upisan u `SystemContextUsageTest`), `GET /portal/appointments/{id}/ics`, `GET /portal/export`, `GET /public/triage/red-flags`; ugovor `openapi.yaml` ažuriran. Klijent `slots` usklađen na `/public/{slug}/booking/slots`; pozivi na nepostojeće rute (certifikat po vakcinaciji, refill, `/public/certificates`) uklonjeni iz klijenta. Nema novih tabela, pa RLS inventar nije mijenjan.
- [x] R-04 `SecurityHeaders` middleware (nosniff, DENY, referrer, permissions, HSTS samo preko HTTPS), bez CSP-a.

Preostalo, razvrstano:
- ODLUKA: D-01 planovi/cijene/entitlements; D-05 receptura (regulatorno); `/public/certificates/{token}` (javna verifikacija certifikata, privatnost); `/portal/medications/{id}/refill` (zavisi od D-05); jedinstven vlasnički identitet kroz ambulante (ADR-0016); CSP (Filament inline); rokovi retencije po državi; fiskalni adapteri po jurisdikciji; ADR-0014 (Laravel 12 / Filament 4).
- KOD, nije urađeno u ovoj grani: D-02 kaskada podsjetnika termina (+ `consent_channels`); D-03 booking limiti/waitlist; D-04 kartoni (čip/pasoš, alergije, prilozi, prijenos); ICS kalendar feed osoblja (traži token/kolonu + migraciju); XLSX izvoz (traži paket); push notifikacije (traži FCM); E-03 UI i politika primaoca; PD-06 Filament stranica; zalihe lijekova na računu. E-01/E-02 (farme) i vlasnička oblast stada/karenca/uzorci su u grani `feat/owner-portal-livestock-samples`.
- PODEŠAVANJE: `PORTAL_OTP_REQUIRE_PRACTICE=true` u produkciji nakon izbora ambulante u klijentu; Caddy scrubbing query stringa; SMS gateway; fiskalni sertifikati; backup/restore proba; UTC (`APP_TIMEZONE=UTC` u okruženju).
- TREĆA STRANA: Flutter SDK build/analyze/test (nije izvršeno, slika nije povučena do kraja), Play Console, FCM, fiskalni sandbox, SMS/WhatsApp/Viber provajderi, GitHub CI izvršenje.

## FAZA 5 (grana `feat/remaining-code-2`)
- [x] R-05 ICS feed kalendara osoblja: `GET /api/calendar/{token}.ics`, token 48 znakova, SHA-256 u `practitioners.calendar_feed_token_hash` (migracija 0041, nova kolona, nema nove tabele pa RLS inventar nepromijenjen), rotacija opoziva, bez podataka vlasnika, Filament akcija "Kalendar (ICS link)", izuzetak u `SystemContextUsageTest`, `CalendarFeedTest`.
- [x] R-06 XLSX izvoz statutornih izvještaja (OpenSpout, samo StringCell, bez formula) i Filament stranica `obrasci` (CSV/XLSX, audit izvoza); paket je već u lock-u (maatwebsite/excel → openspout).
- [x] R-07 Push iza flaga `PUSH_ENABLED` (zadano isključeno), JEDAN sistem sa vlasničkim portalom: tabela `owner_devices` i `POST/DELETE /portal/devices` iz main-a (404 dok je isključeno); dodano `FcmPushSender` (FCM HTTP v1, implementira `PushSender`; Null dok nije uključeno i podešeno), `PushNotifier` (neutralan tekst, neispravan token se briše) i kanal `push` u kaskadi podsjetnika uz izričit pristanak i registrovan uređaj. Firebase projekat, DPA i DPIA su treća strana/odluka; Flutter registracija tokena je u main-u (`push_registration.dart`).

## FAZA 6 (grana `feat/close-final`)

Urađeno:
- [x] F-01 PHPStan: `BadgeColumn` (25 datoteka) zamijenjen sa `TextColumn::badge()->color(fn)`; popravljeni `static::`→`self::` privatni pozivi u `TranslatedResource` (36 nalaza), suvišni `(int)` castovi nad ID kolonama, ne-boolean uslovi (`&&`/ternary), zastarjeli `->size()`/`->registration(false)`, proširenja tipova (`int|string` ID-jevi u `SchedulingService`, `EmergencyRoutingService`, `Appointment::findConflicts`, dva joba). Baseline regenerisan i smanjen; ostatak je obrazložen u zaglavlju `platform/phpstan-baseline.neon`.
- [x] F-02 Nekorišteni Composer paketi uklonjeni nakon grep-a nula referenci (kod, config, rute, testovi, migracije): spatie activitylog/health/schedule-monitor/webhook-client/webhook-server/responsecache/fractal/sluggable/translatable/permission, laravel scout/telescope/cashier, maatwebsite/excel, l5-swagger, swagger-php, predis, google2fa-laravel, ramsey/uuid, brick/math, league/flysystem (eksplicitni zahtjevi; dolaze tranzitivno gdje trebaju), dev: sail, pest (+ 4 plugina), rector, boost. `stripe/stripe-php` je ranije dolazio tranzitivno preko Cashiera a koristi ga `PaymentWebhookController`: sada je eksplicitan zahtjev. Zadržano: sanctum, horizon, dompdf, simple-qrcode, google2fa, aws s3 (`filesystems.php`), tinker (dev alat), carbon (direktno korišten).
- [x] F-03 Nestabilan `tests/Feature/PortalWeb`: uzrok je dijeljeno stanje; `<env>` u `phpunit.xml` ne pobjeđuje varijable koje već postoje u okruženju (`CACHE_STORE=redis` iz compose-a/ljuske), pa su brojači rate limitera i OTP-a (po telefonu: 10 min, dnevni, verifikacija) curili između testova i između pokretanja. Rješenje: `tests/bootstrap.php` fiksira array/sync drivere prije Laravel-a, trait `DeterministicThrottle` čisti brojače i zamrzava sat na podne. Dokazano: sa `CACHE_STORE=redis` u okruženju test je ranije padao, sada prolazi. Sporedno: `0080` migracija koristi `CREATE OR REPLACE FUNCTION` pa se test baza može ponovo koristiti bez ručnog reseta.
- [x] F-04 Flutter ARB: dodani `app_sr.arb`, `app_hr.arb`, `app_sr_Cyrl.arb` (sr ekavica, hr, ćirilica transliteracijom iz sr). Generisani Dart (`app_localizations*.dart`) NIJE regenerisan (nema Flutter SDK-a); CI korak `flutter gen-l10n` ga pravi. Ljudska provjera prevoda i dalje otvorena (W-15, C-15).
- [x] F-05 Filament 4 struktura direktorija: odgođena namjerno, razlozi i postupak u `docs/architecture/FILAMENT4-STRUCTURE.md`.

Preostalo, razvrstano (stanje na kraju ove grane):
- ODLUKA: D-01 planovi/cijene (EntitlementService), E-02 depoziti i paketi (cijene, fiskalno), E-04/TB-16 AI (O-1..O-6), E-05 registar/čipovi, TB-13 fotografija izgubljenog ljubimca (privatnost), O-7..O-10, D-05 receptura, TG-11, kanali D-01..D-05 (spec 008).
- KOD, izvodljivo, NIJE urađeno u ovoj grani: TB-11 prebacivanje termina na drugog veterinara, TB-12 pregled prijava izgubljenih ljubimaca u Practice panelu, TB-15 obavještenje o novom zahtjevu termina, OP-13 pregled karenci/uzoraka u ordinaciji, OP-11 upload PDF nalaza iz uzorka, TB-14, W-16 dijeljenje kartona iz weba, C-12..C-14 (kanali), D-03 Filament stranica liste čekanja, PD-03(d)/PD-06 UI dopune.
- KOD, traži Flutter SDK (nije dostupan): TB-10, OP-10 (Flutter dio), W-19, D-07 PWA/Android build, PD-08, regeneracija `app_localizations*.dart`.
- PODEŠAVANJE / TREĆA STRANA: P-01..P-06, T-01..T-04, OP-09 (FCM/APNs), W-17 web push, W-18 Lighthouse u CI-ju (traži izvršenje na stvarnom CI-ju), VD-07/VD-09/VD-10, VS-001..VS-013 (epici, planirano).
