# Zadaci 004

Oznaka `[x]` tek kad verify prođe. Jedan zadatak po sesiji (AGENTS.md). FAZA 1 su zadaci iz grane `chore/audit-and-parity`.

## FAZA 1 (ova grana)
- [x] F1-01 Audit (docs/AUDIT-2026-12.md)
- [x] F1-02 Konkurencija i plan pariteta (docs/PARITY-PLAN.md)
- [x] F1-03 Spec 004
- [ ] F1-04 CI popravak (putanje, gitleaks), Pint i PHPStan zeleni
- [ ] F1-05 `deploy:check` kao klasa koja puca + docs/DEPLOYMENT.md
- [ ] F1-06 Testovi: container bindings, RLS inventory (dokumentuje 2 poznata izuzetka), duple registracije listenera
- [ ] F1-07 Srpska latinica zadana + SetUiLocale + test
- [ ] F1-08 Ispravka ruta (`/`, `/dashboard`), Kernel zaostaci
- [ ] F1-09 CHANGELOG
- [ ] F1-10 Brend (Moj Veterinar): wordmark, tema, PWA, email, lang

## FAZA 2 (jaki model gdje je označeno)
### PK-A Sigurnosna osnova (JAK MODEL)
- [ ] A-01 Tenant iz članstva; zaglavlje X-Organization-ID samo uz provjeru članstva + test A/B
- [ ] A-02 RLS aktivacija: set_config po zahtjevu i job-u, FORCE, politike fail-closed; RLS za `memberships`, `organization_locales`; test svih tenant tabela
- [ ] A-03 Audit servis (`app/Support/Audit`), append-only trigger, test upisa
- [ ] A-04 MFA za osoblje (google2fa), Sanctum expiration, throttle
- [ ] A-05 Hitni tok: token umjesto rednog ID-a, bez animal_id/owner_id od anonimnog, bez lat/lng u queue-u, throttle
- [ ] A-06 Portal OTP izvan auth:sanctum, hash, throttle, SendOtpSms job
- [ ] A-07 `platform_admin` bez implicitnog kliničkog pristupa
- [ ] A-08 Webhook potpisi (Stripe, PayPal, Viber, WhatsApp, SMS)
- [ ] A-09 Ukloniti lat/lng kolone vlasnika/životinje (migracija + schema)
### PK-B
- [ ] B-01 Fiskalni sloj fail-closed + neutralna stavka "Usluga"
- [ ] B-02 Scheduler: usklađeni nazivi komandi (Laravel 11 `routes/console.php` Schedule), ispravan `emergency:cleanup`
- [ ] B-03 ADR: usklađivanje stack-a (11/3.3 naspram 12/4)
- [ ] B-04 `tests/Feature` tenant-isolation suite i factoryji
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
