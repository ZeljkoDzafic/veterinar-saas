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
- [ ] A-10 Vlasnički portal: ispravan guard/token (owner), vlastiti RLS kontekst vlasnika, ispravke `RecordsController`/`ConsentController` (N4)
- [ ] A-11 Anonimno zakazivanje bez tuđeg `animal_id`/`owner_id` (verifikacija ili nova evidencija) (N5)
- [ ] A-12 Koordinate samo u POST tijelu / scrubbing access loga za `nearby` i direktorijum (N6)
- [ ] A-13 `audit_logs` particionisanje i retencija, `deploy:check` provjera particija (N12)
- [ ] A-14 Regenerisati `db/schema.sql` (`pg_dump`) i vratiti schema-drift provjeru u CI (N11)
- [ ] A-15 Vezati Sanctum tokene za organizaciju/ability (S7 ostatak)

### PK-B
- [ ] B-01 Fiskalni sloj fail-closed + neutralna stavka "Usluga"
- [ ] B-02 Scheduler: usklađeni nazivi komandi (Laravel 11 `routes/console.php` Schedule), ispravan `emergency:cleanup`
- [x] B-03 ADR: usklađivanje stack-a (11/3.3 naspram 12/4): `docs/architecture/adr/ADR-0014-uskladjivanje-stacka.md` (PRIJEDLOG, čeka odluku)
- [x] B-04 `tests/Feature` tenant-isolation suite (DB + HTTP/panel), schema-driven `TenantRowFactory`, test inventara tabela
### PK-D
- [ ] D-01 EntitlementService i planovi
- [ ] D-02 Kaskada podsjetnika + consent_channels
- [ ] D-03 Booking limiti, samootkazivanje, waitlist, ICS
- [ ] D-04 Kartoni: čip/pasoš, alergije, težina, prilozi, više vlasnika, prijenos
- [ ] D-05 Receptura i lijekovi (NEPOTVRĐENO regulatorno), račun lijekova + zaliha
- [x] D-06 Brisanje naloga, izvoz, retention dry-run (grana `feature/port-from-dental`: PD-01, PD-05)
- [ ] D-07 Android/PWA hardening; Flutter `flutter create`, analyze, test; poravnati `apiBaseUrl` sa rutama
### PK-E
- [ ] E-01 Farme i terenske posjete
- [ ] E-02 Depoziti i paketi
- [~] E-03 Cross-clinic dijeljenje UX (servis, čitač, istek, opoziv i audit su gotovi u PD-03; UX i Policy čekaju sigurnosnu granu)
- [ ] E-04 AI nacrt (nikad dijagnoza)
- [ ] E-05 BUDUĆE: registar/čipovi

## FAZA 3 — port iz dental-saas (grana `feature/port-from-dental`)

Izvor i tabela statusa: [docs/PORT-FROM-DENTAL.md](../../../docs/PORT-FROM-DENTAL.md). Ne dira tenant middleware, RLS politike/uloge, audit servis, auth/MFA, hitni tok, OTP, `platform_admin` ni webhook potpise (to je `feature/security-p0`). Migracije 0017_01_01_000030..32. Verifikovano: Pint i PHPUnit u kontejneru (PHP 8.4, PostgreSQL 17); PHPStan i Flutter vidi CHANGELOG.

- [x] PD-01 Brisanje i izvoz naloga vlasnika: javni zahtjev sa istim odgovorom za svaku adresu, jednokratan potpisan link koji izvršava tek POST, grace period (`PRIVACY_DELETION_GRACE_DAYS`, zadano 14), anonimizacija uz minimalan zapis, nadolazeći termin blokira (ne otkazuje tiho), izvoz JSON kroz sve ambulante, `owners:process-account-requests` dnevno. Pravni tekst i rok grace perioda NEPOTVRĐENI.
- [x] PD-02 Marketinški pristanak (`marketing_consents`, RLS, opoziv, verzija teksta, audit) + rođendanske čestitke za ljubimce (`animals:birthday-greetings`) i recall (`animals:recall-invites`: kontrola i revakcinacija) samo uz pristanak, samo e-poštom (jedini kanal koji šalje), odjava jednim klikom (potpisan link, POST), Filament akcija na vlasniku. Otvoreno: pristanak kroz vlasnički portal (čeka auth iz sigurnosne grane), kaskada SMS/Viber/WhatsApp (čeka kanale), rođendan VLASNIKA (šema nema datum rođenja), pravni tekst pristanka.
- [~] PD-03 Dijeljenje kartona između ambulanti uz saglasnost: `ConsentSharingService` (mapirano na `consents`, jedan red po kategoriji, istek obavezan, opoziv, `consents:expire-shares`) i `SharedRecordReader` (provjera pri SVAKOM čitanju, audit u obje ambulante). TODO nakon sigurnosne grane: (a) Policy ko u primaocu smije čitati, (b) portal endpoint za davanje/opoziv, (c) RLS politika "primalac vidi saglasnosti upućene sebi" pa `sharedWith()` postaje jedan upit, (d) UI.
- [~] PD-04 API ključevi po ambulanti (`api_keys`, RLS, hash, dozvole, istek, rotacija sa grace periodom, opoziv, audit bez tajne, rate limit po ključu), integracioni API (`/api/integration/practice|appointments`), Filament stranica za org_admin, ugovor `openapi.yaml` proširen (javne, booking, portal, integracione rute) + test "ruta mora biti u ugovoru" (i obrnuto, `x-status: planned`), javni `/api-docs`. TODO: kad sigurnosna grana definiše hitni ugovor (A-05), ukloniti izuzetak `public/emergency` iz `OpenApiContractTest`; kad se uvede tenant iz članstva, `ApiKeys` stranica čita istu apstrakciju (`TenantContext::getTenantId`). Spoj sa auth granom: `routes/api.php` ima jednu `require` liniju na kraju.
- [x] PD-05 Retention review/report (dry-run, nikad ne briše) + pregled za platform admina; test da brisanje naloga i retention ne konfliktuju. Rokovi po državi NEPOTVRĐENI.
- [~] PD-06 Okvir statutornih izvještaja (registar šablona, validator, agregati, CSV `reports:statutory`, NEPOTVRĐENO oznaka). Nema potvrđenih obrazaca; `vet-evidence-placeholder` je samo mjesto za polja. Filament stranica nije građena.
- [x] PD-07 Imenik: ulazi ograničeni (`per_page` je bio neograničen), LIKE džokeri, `radius_km` po ugovoru, filter `emergency` = dežurna sada (uključuje noćne smjene), `on_duty_now`, `no-store`, test da koordinate ne idu u log/queue. Hitno rutiranje (`/emergency/nearby`, token, koordinate u queue-u) ostaje u sigurnosnoj grani.
- [~] PD-08 Flutter / Android hardening: vidi sekciju Mobile u CHANGELOG-u.
- [ ] PD-09 TODO za sistemske poslove nakon sigurnosne grane: `OrganizationRunner` (jedno mjesto) zamijeniti njihovim mehanizmom za sistemske poslove ako ga uvedu; `organizations` je pod RLS-om (vidi samo tekuću), pa runner listu ambulanti čita preko `DB_MIGRATION_CONNECTION`.
