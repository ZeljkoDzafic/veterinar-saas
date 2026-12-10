# Plan 004

[Spec](spec.md) · [Zadaci](tasks.md)

## Redoslijed
1. FAZA 1 (ova grana `chore/audit-and-parity`): audit, plan pariteta, ovaj spec, brzi dobici u kodu (CI, deploy:check, testovi koje je moguće dodati bez promjene ponašanja, jezik, brend).
2. FAZA 2: PK-A (sigurnosna osnova) prije svega ostalog jer su nalazi S1-S9 kritični; zatim PK-B ostatak, pa PK-D redom P1.
3. PK-E tek nakon pilota.

## Rizici i odluke koje čekaju vlasnika
- **Stack:** `composer.json` je Laravel 11 / Filament 3.3, dokumentacija tvrdi 12 / 4. Potrebna odluka (ADR): dokumentaciju uskladiti ili nadograditi stack.
- **RLS dizajn:** `FORCE ROW LEVEL SECURITY` + aplikativna rola bez SUPERUSER/BYPASSRLS + `set_config` po zahtjevu/job-u; politike s `current_setting(..., true)` fail-closed. Jak model (AGENTS.md routing).
- **Hitni tok:** nepogađajući token i kontrakt sa Flutter klijentom mijenjaju javni API (verzionisati).
- **Hitni brojevi, fiskalizacija, evidencija lijekova, čipovi:** NEPOTVRĐENO, traži pravnu provjeru.
- **Koordinate:** `owners`/`animals` imaju latitude/longitude kolone, što je u koliziji sa pravilom 6; migracija za uklanjanje uz plan podataka.
- **GitHub Actions** (billing) možda ne radi; CI je ispravljen ali nije dokazan na GitHubu.

## Verifikacija
Docker: PHP 8.4 + PostgreSQL 17; Pint, PHPStan, PHPUnit; Flutter analyze/test ako mobile ima `flutter create` platforme.
