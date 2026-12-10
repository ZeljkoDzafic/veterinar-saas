# Changelog

Format: [Keep a Changelog](https://keepachangelog.com/). Datumi su 2026.

## [Unreleased]

### Added (port iz dental-saas, grana `feature/port-from-dental`; vidi docs/PORT-FROM-DENTAL.md)
- Brisanje i izvoz naloga vlasnika: javni zahtjev (isti odgovor za svaku adresu), jednokratan potpisan link koji izvršava tek POST, grace period, anonimizacija uz minimalan zapis, JSON izvoz.
- Marketinški pristanak (`marketing_consents`), rođendanske čestitke za ljubimce i recall (kontrola, revakcinacija) samo uz pristanak; odjava jednim klikom.
- Dijeljenje kartona između ambulanti uz saglasnost (`ConsentSharingService`, `SharedRecordReader`).
- API ključevi po ambulanti, integracioni API, test sinhronizacije ugovora i ruta, javni `/api-docs`.
- Retention review/report (dry-run) i pregled za platform admina; okvir statutornih izvještaja (NEPOTVRĐENO).
- Imenik: ograničeni ulazi, filter `emergency` (dežurna sada), `no-store`.
- Migracije 0017_01_01_000030..32, `PORT-0001` ADR, `phpstan-baseline-port.neon`.

### Napomene
- Nema `personal_access_tokens` ni `jobs` migracije u repou (Sanctum tokeni i database queue ne rade dok se ne dodaju).
- Nije verifikovano: Flutter, CI.

### Added
- Audit repoa (`docs/AUDIT-2026-12.md`), plan pariteta sa konkurencijom (`docs/PARITY-PLAN.md`), spec-kit 004.
- `deploy:check` kao stvarna release kapija (izlazni kod 1 pri padu) i `docs/DEPLOYMENT.md`.
- Srpska latinica kao zadani jezik; `SetUiLocale` middleware; `lang/{sr,bs,hr,en,sr-Cyrl}`.
- Testovi: smoke rute, container bindings, duple registracije listenera, RLS inventar, fiskalni fail-closed, API hardening, deploy:check.
- gitleaks u CI-ju.

### Changed
- CI popravljen (radni direktoriji; uklonjen nepostojeći schema-drift job i `echo` deploy jobovi).
- Sanctum tokeni ističu (zadano 30 dana, `SANCTUM_TOKEN_EXPIRATION_MINUTES`).
- Javne i portal rute imaju throttling; hitni POST strože (10/min).
- Fiskalizacija: sve jurisdikcije isključene zadano, adapteri se kreiraju lijeno, stavke računa neutralne ("Usluga").
- PHPStan baseline (71 zatečen nalaz) tako da analiza čuva novi kod; Pint primijenjen.

### Fixed
- Nedostajući importi (`Str`, `Storage`, `Number`, `Log`, `Mail`), nepostojeći `VaccinationReminderMail`, link na nepostojeći `InventoryBatchResource`.
- `/` i `/dashboard` vraćali 500 (Jetstream referenca); `/` preusmjerava na `/practice`.
- OTP prijava vlasnika bila iza `auth:sanctum` (nedostupna).
- `FiscalizationService` se nije mogao kreirati bez certifikata.
- `emergency:cleanup` neispravan `in` operator; mrtvi Laravel 10 Kernel-i uklonjeni, raspored premješten u `routes/console.php`.
- Generirani artefakti (`storage/framework`, `bootstrap/cache`) uklonjeni iz gita.

### Known issues (vidi audit)
- RLS se ne aktivira po zahtjevu; tenant se može odrediti zaglavljem; audit se ne upisuje; nema MFA-a. Faza 2, zadaci A-01..A-09 u spec-u 004.
