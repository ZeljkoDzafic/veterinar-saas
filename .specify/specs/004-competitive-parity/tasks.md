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
- [ ] D-06 Brisanje naloga, izvoz, retention dry-run
- [ ] D-07 Android/PWA hardening; Flutter `flutter create`, analyze, test; poravnati `apiBaseUrl` sa rutama
### PK-E
- [ ] E-01 Farme i terenske posjete
- [ ] E-02 Depoziti i paketi
- [ ] E-03 Cross-clinic dijeljenje UX
- [ ] E-04 AI nacrt (nikad dijagnoza)
- [ ] E-05 BUDUĆE: registar/čipovi
