# ADR-0020: Planovi pretplate i entitlements (jedan izvor istine, iza zastavice)

- Status: **PRIJEDLOG** (implementirano u grani `feat/d01-e02-e04-e05`; ovo je preporuka za ljudski pregled, ne definitivan zaključak). Cijene, stvarni limiti i nazivi planova su poslovna odluka vlasnika proizvoda.
- Datum: 13. 12. 2026.
- Zadatak: D-01 (`.specify/specs/004-competitive-parity/tasks.md`)
- Povezano: TG-10 (`GroupUserLimit`, limiti 5/20/100 iz TD Aneksa 3), ADR-0007 (RLS), ADR-0017 (AI nacrt), ADR-0021 (depoziti i paketi). Obrazac je preuzet iz `servisnaknjiga` (`config/plans.php`, `PlanCatalog`, `EntitlementService`, zastavica `plan_entitlements`, plan nikad u autorizaciji) i `termini-saas` (stanje plana: probni period, odgoda, istek).

## Kontekst
Tender i konkurencija traže različite pakete (broj korisnika, jedinice grupacije, AI, kanali poruka, API, prioritet u imeniku). Do sada su jedini limiti bili tvrde granice grupacije (`config/groups.php`). Cijene i paketi još nisu odlučeni, pa kod smije nositi samo MEHANIKU, ne brojke koje bi izgledale kao ponuda.

## Odluka
1. **Definicija planova u `config/plans.php`**: za svaki plan `limits` (korisnici, ambulante i apoteke u grupaciji, životinje, vlasnici, pohrana MB, API ključevi) i `entitlements` (AI nacrt bilješke, SMS/Viber/WhatsApp/Telegram kanal, grupacija, skladišta, API pristup, prioritet u imeniku, depoziti i paketi). `price` je namjerno `null` svuda i nijedna logika ga ne čita. `basic`, `standard` i `group` su PRIMJERI (`example => true`, brojevi nisu potvrđeni); `pilot` je plan bez ograničenja za postojeće ambulante.
2. **Jedan servis**: `EntitlementService` (`can(feature)`, `limit(key)`, `usage(key)`, `assertCanAdd`, `assertCan`, `summary`, `assignPlan`) i `PlanCatalog` (čita konfiguraciju). Svi ostali dijelovi pitaju samo njega. Plan se NIKAD ne koristi u Policy/Gate odlukama ("ko smije" i "šta plan dozvoljava" su odvojena pitanja).
3. **Zastavica `plan_entitlements`** (`PLAN_ENTITLEMENTS_ENABLED`, zadano ISKLJUČENO). Isključena: `can()` je uvijek true, `limit()` uvijek null, ništa ne baca, pa uključenje koda ne mijenja postojeće ponašanje. Panel i dalje prikazuje pravi plan, ali kaže da se limiti ne provode.
4. **Plan po organizaciji**: kolone `organizations.plan_code` i `plan_assigned_at` (migracija `0110_01_01_000001`); `NULL` = `plans.default` (`pilot`, bez ograničenja). Trial i pretplata koriste postojeće `trial_ends_at` / `subscription_ends_at`. Stanje: `unassigned`, `active`, `trial`, `grace` (`PLAN_GRACE_DAYS` nakon isteka pretplate), `trial_expired`, `lapsed`; istekli i nepoznat kôd padaju na `plans.fallback` (`basic`), nikad na povoljniji plan. Podaci se NE brišu i ništa se ne zaključava; blokira se samo kreiranje preko limita i funkcije van plana. Plan `pilot` ne traži pretplatu.
5. **Grupacija**: jedinice koriste plan CENTRALE (jedan plan po grupaciji); `users`, `clinics`, `pharmacies` se broje na nivou grupacije, ostali limiti po ambulanti. Efektivni limit je MANJI od plana i tvrde granice iz `config/groups.php` (5 apoteka, 20 ambulanti, 100 korisnika); plan ih nikad ne može povećati.
6. **Provedba pri kreiranju** (samo uz uključenu zastavicu): korisnici kroz jedinstvenu ulaznu tačku `GroupUserLimit::attach` (isto zaključavanje reda centrale kao TG-10; važi i za samostalnu ambulantu), jedinice grupacije u `OrganizationGroupService`, a životinje, vlasnici, dokumenti (pohrana) i API ključevi na Eloquent `creating` događaju (`EnforcePlanLimits`), pa važi za panel, API i servise. Prekoračenje je `PlanLimitExceededException` / `FeatureNotInPlanException` (HTTP 422 sa kodom `plan_limit_reached` / `plan_feature_missing`, ili obavijest u panelu), nikad 500. Kanali poruka: `ChannelSettings::enabledFor` vraća false za kanal koji plan ne uključuje.
7. **Administracija**: platform admin dodjeljuje plan u formi organizacije (`EntitlementService::assignPlan`: validacija koda, audit `organization.plan_assigned` sa starim i novim kodom). Ambulanta vidi plan, stanje, potrošnju i funkcije na stranici "Plan i potrošnja" (samo čitanje, org admin).
8. **Brojanje** prelazi granicu tenanta (centrala/jedinice), zato je uski `SystemContext` upit koji vraća samo brojeve i polja plana (`SystemContextUsageTest`).

## Posljedice i otvorena pitanja
- Dobijamo: mehaniku planova bez ugovorenih cijena, bez promjene ponašanja dok se zastavica ne uključi.
- NIJE odlučeno (vlasnik): nazivi planova, stvarni limiti, cijene i valute, trajanje probnog perioda i odgode, šta se dešava s ambulantom poslije dužeg isteka (ovdje samo fallback plan, bez zaključavanja), billing provajder i fakturisanje pretplate.
- `plan_code` je kolona na redu organizacije kojeg ambulanta (RLS) tehnički može upisati; nijedan ekran to ne nudi, a promjena se vidi u auditu platforme samo kad ide kroz admin. Ako plan postane prodajna granica, upis treba ograničiti na platformski kontekst.
- Provedba nije transakciono zaključana osim za korisnike grupacije: dva istovremena kreiranja na granici mogu preći limit za jedan. Limit je komercijalan, ne sigurnosni.
- Pohrana se računa iz `documents.file_size` (MB, zaokruženo naviše), ne iz stvarnog zauzeća diska.
