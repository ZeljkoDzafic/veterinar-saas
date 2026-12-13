# ADR-0014: Usklađivanje stacka (Laravel 11 / Filament 3.3 naspram dokumentovanog 12 / 4)

- Status: **IZVRŠENO** (grana `feat/upgrade-laravel12-filament4`; odluka vlasnika proizvoda: opcija 1. Opis izvršenja je ispod; to je zapis rada za ljudski pregled, ne definitivan zaključak o kvaliteti nadogradnje)
- Datum: 10. 12. 2026.
- Zadatak: B-03 (spec 004)
- Povezano: `AGENTS.md` ("Stack (zaključan, ne mijenjati bez novog ADR-a)"), `docs/AUDIT-2026-12.md` § 4

> Sve brojke o podršci verzija, kompatibilnosti paketa i trajanju posla su **procjene iz opšteg znanja i pregleda koda**, ne provjerene na primarnim izvorima. Prije odluke provjeriti: politiku podrške Laravela, Filament vodič za nadogradnju i kompatibilnost paketa. Pravne/regulatorne implikacije nisu analizirane.

## Kontekst (provjereno u repou)

| Stavka | Dokumentovano (AGENTS.md, README) | Stvarno (`composer.lock`) |
|---|---|---|
| Laravel | 12 | **11.57.2** (`composer.json`: `^11.0`) |
| Filament | 4 | **3.3.61** (`^3.2`) |
| Livewire | (uz Filament 4) | 3.8.13 |
| PHP | 8.4 | `^8.3`, runtime 8.4 (Docker slika) |
| Carbon | (uz Laravel 12: 3.x) | `nesbot/carbon ^2.73` |

Obim koda vezan za Filament: **103 fajla / ~6.800 linija** u `app/Filament`, od toga 28 fajlova koriste `Forms`/`Tables` komponente (17 Practice resursa, 1 Platform resurs). Nakon grane `feature/security-p0` postoje E2E testovi koji renderuju stvarni Practice i Platform panel pod neprivilegovanom DB ulogom, što je mreža za nadogradnju koje ranije nije bilo.

Dodatno: `composer.json` povlači pakete koje kod **ne koristi** (pretraga `app/ routes/ config/ database/`: nula referenci): `spatie/laravel-multitenancy`, `-activitylog`, `-health`, `-schedule-monitor`, `-webhook-client`, `-webhook-server`, `-responsecache`, `-fractal`, `-sluggable`, `-translatable`, `-permission` (samo ServiceProvider), `laravel/cashier`, `laravel/scout`, `laravel/telescope`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `simplesoftwareio/simple-qrcode`, `darkaonline/l5-swagger`. Posljedica u praksi: `spatie/laravel-multitenancy` je svojim zadanim ponašanjem lomio svaki queue job (neutralisano u `config/multitenancy.php`).

## Opcije

1. **Nadograditi kod na dokumentovani stack** (Laravel 12, zatim Filament 4). 
2. **Ispraviti dokumentaciju na stvarni stack** (Laravel 11 / Filament 3.3) i ostati.
3. Preskočiti na najnovije (Laravel 13 / Filament 5) — NEPOTVRĐENO da su pogodne; van obima.

## Preporuka

**Opcija 1, u dva odvojena koraka, tek poslije spajanja grane `feature/security-p0`**, uz prethodno čišćenje nekorištenih paketa.

Razlozi (procjena):
- Laravel 11 je, koliko je poznato, izašao iz perioda sigurnosnih ispravki (NEPOTVRĐENO, provjeriti tablicu podrške na laravel.com): sigurnosni proizvod za zdravstvene podatke ne bi smio biti na verziji bez sigurnosnih zakrpa.
- `AGENTS.md`, README i ADR-ovi već pretpostavljaju 12/4; ispravljanje dokumentacije (opcija 2) znači trajno odustajanje od odluke i ponavljanje iste rasprave.
- Obim Filament koda je mali dok je mali: svaki novi resurs (faza 3) povećava trošak kasnije nadogradnje. Nadogradnja prije proširenja je jeftinija nego poslije.
- Nove sigurnosne kontrole (RLS, MFA, audit) imaju E2E testove, pa se regresije hvataju.

## Plan i procjena nadogradnje (grube procjene, validirati spikeom)

| Korak | Šta | Procjena | Glavni rizici |
|---|---|---|---|
| 0 | Ukloniti nekorištene pakete (lista gore), `composer.lock` regenerisati | 0,5 dan | Skriveni runtime efekti paketa koji se auto-otkrivaju (npr. multitenancy); pokrenuti pun test + `deploy:check` |
| 1 | Laravel 11 → 12: `composer.json` (`laravel/framework ^12`, **`nesbot/carbon ^3`**), prilagoditi ovisnosti, pokrenuti suite | 0,5–1,5 dana | Carbon 3 promjene (npr. `diffInHours` vraća float, znakovi), kompatibilnost `maatwebsite/excel`/dompdf ako se zadrže, `Schedule`/`bootstrap/app.php` bez promjena |
| 2 | Filament 3.3 → 4: Filament upgrade alat (automatski dio), ručno prepisivanje forme/tablica na nove `Schema` namespace-ove, provjera `FilamentUser`/`HasName` ugovora, tema (`Brand`), testovi panela | 3–6 dana | 103 fajla; promjene signatura (`form()`/`table()`), zadana vidljivost fajlova, navigacijske grupe (u v3 već smo naletjeli na pravilo group+item ikone), plugin `filament/spatie-laravel-translatable-plugin` (kompatibilnost sa 4 NEPOTVRĐENA) |
| 3 | Pint/PHPStan/Larastan na novom stacku; PHPStan 1.x je star (upozorenje u CI), razmotriti 2.x | 0,5–1 dan | Baseline se mijenja |

Ukupno: **oko 5–9 radnih dana** jednog iskusnog Laravel/Filament programera uključujući ispravke testova. Rollback: svaki korak je zaseban PR sa zelenim suiteom; destruktivnih migracija nema.

## Dopuna (faza 3, `feature/phase3`)

- `barryvdh/laravel-dompdf` se sada koristi (`GenerateCertificatePdf`, N13): nije za uklanjanje u koraku 0. `simplesoftwareio/simple-qrcode` i dalje nije korišten.
- Nova zavisnost stack-a: Sanctum tokeni vezani za organizaciju (A-15) i `Owner` kao `tokenable` (A-10) oslanjaju se na `laravel/sanctum ^4`; pri koraku 1 provjeriti `Guard`/`PersonalAccessToken` API i naš `App\Models\PersonalAccessToken`.
- Testovi koji štite nadogradnju: pun suite (389 testova), `SchemaDriftTest` (šema), `OpenApiContractTest` (rute), `PortalUnderRlsTest` i `OrganizationBoundTokenTest` (auth), render panela pod `veterinar_app`.
- Dodatni rizici koraka 1 (Carbon 3): `EmergencyDutyShift`/`DutyNowResolver` računaju sa `CarbonImmutable`, a `AuditPartitions` sa mjesecima (`addMonths`); provjeriti ponašanje na kraju mjeseca.
- Dodatni rizik koraka 2 (Filament 4): `InvoiceResource` akcija `fiscalize` koristi `Filament\Notifications\Notification`, `Tables\Actions\Action` (v3 namespace).

## Izvršenje (grana `feat/upgrade-laravel12-filament4`)

Nadogradnja je urađena u jednoj grani, ali kao odvojeni commiti po koracima. Test okruženje: PHP 8.4, PostgreSQL 17, testovi sami migriraju praznu bazu.

| Stavka | Prije | Poslije |
|---|---|---|
| PHP | `^8.3` | `^8.4` (platform 8.4.0) |
| Laravel | 11.57 | 12.77 |
| Filament | 3.3.61 | 4.17.6 (Schemas paket, Livewire 3) |
| Carbon | `^2.73` | `^3.0` |
| PHPStan / Larastan | 1.x bez Larastana | 2.x + `larastan/larastan ^3` |
| `darkaonline/l5-swagger`, `zircote/swagger-php` | 8 / 4 | 9 / 5 (traži Laravel 12) |

Odluke:
- **Koraci 1 i 2 spojeni u jednu granu** (Laravel 12 pa Filament 4 u istom lock-u) jer je rizik Laravel 12 mali, a testovi pokrivaju oba.
- **Uklonjeno `spatie/laravel-multitenancy`** (korak 0 iz plana): nema referenci u kodu, nema Laravel 12 verzije koja se razrješava uz ostale pakete, a ranije je lomio queue jobove. `config/multitenancy.php` obrisan. Tenancy ostaje `TenantContext` + RLS (ADR-0007).
- **Uklonjeno `filament/spatie-laravel-translatable-plugin`**: kod ga nije koristio (nula referenci). Ostali nekorišteni paketi (activitylog, health, cashier, scout, telescope, excel, qrcode, ...) NISU uklonjeni u ovoj nadogradnji; razrješavaju se uz Laravel 12 i ostaju za zaseban čišćenje.
- **Filament kod**: pokrenut službeni `filament/upgrade` (`vendor/bin/filament-v4 app`, Rector). Njegov dio izvan `app/Filament` (samo uvoz imena klasa) je vraćen jer nije bio potreban. `Form` -> `Schema`, `Forms\Get/Set` -> `Schemas\Components\Utilities\Get/Set`, `Section` -> `Schemas\Components\Section`, `Tables\Actions` -> `Filament\Actions`, tipovi `$navigationIcon`/`$navigationGroup`, `$view` nestatičan. `filament/upgrade` nije ostavljen u `composer.json`.
- **Struktura direktorija resursa nije premještena** na novu v4 konvenciju (`Resources/Animals/AnimalResource.php`): v4 podržava staru strukturu, a premještanje bi mijenjalo imena klasa na ~140 mjesta bez funkcionalne koristi. Može se raditi naknadno.
- **`BadgeColumn`** (zastarjelo u v4, još radi) zadržan u postojećim resursima; zamjena sa `TextColumn::badge()` ostaje kao zaseban posao. PHPStan ga prijavljuje kao deprecated (baseline).
- **Carbon 3**: `diffIn*` vraća signed float. Popravljena mjesta gdje se oslanjalo na apsolutnu cijelu vrijednost (`SchedulingService`, `VaccinationService`, `Medication`, `Encounter`, `AnesthesiaRecord`, `HospitalizationRecord`, `ProcessAppointmentReminder`, `InventoryService`, `Vaccination`): `(int) abs(...)` ili `(int)` za potpisane.
- **Tema panela**: `public/brand/filament.css` ažuriran na v4 klase (`fi-sidebar-item-btn`, `fi-sidebar-item.fi-active`, `fi-ta-empty-state-icon-bg`); ostali selektori provjereni naspram v4 blade fajlova. Repo nema Vite/Tailwind build za panel (Filament 4 donosi vlastite asset-e; `filament:upgrade` ih objavljuje).
- **Prikaz vlasnika**: v4 nema `filament-panels::resources.pages.view-record`; `view-with-channels.blade.php` koristi `<x-filament-panels::page>{{ $this->content }}`.
- **Prijevodi (sr/bs)**: Filament 4 je promijenio raspored ključeva (npr. `auth/pages/login` umjesto `pages/auth/login`) i dodao pakete `filament-schemas`, `filament-widgets`. `lang/vendor/*` je regenerisan iz isporučenih `sr_Latn`/`bs` paketa uz zadržavanje naših izmjena (npr. "šifra"); za 5 ključeva `filament-widgets` (bs) i 4 Laravel 12 ključeva validacije ručno dodan prijevod. `PanelTranslationsTest` ažuriran (schemas/widgets umjesto spatie plugina). Prevodi iz Filament paketa su strojno/ zajednički i trebaju jezički pregled.
- **Testovi**: Filament 3 API u `ClinicalRecordAiSectionTest` (`mountFormComponentAction`) zamijenjen sa `callAction(TestAction::make(...)->schemaComponent(...))`; `assertFormFieldIsHidden` na polju skrivene sekcije (u v4 polje ne postoji u shemi) zamijenjen provjerom da tekst nije prikazan.
- **CSP**: panel osoblja (`/practice`, `/platform`) i dalje nema CSP (`SecurityHeaders::CSP` se primjenjuje samo na `/moj-portal` kroz `PortalWebHeaders`); portal nije Filament, pa Filament 4 asseti na njega ne utiču. Ako se CSP kasnije uvede i za panel, Filament 4 i dalje koristi inline skripte/stilove.
- **PHPStan**: ažurirana konfiguracija (uklonjeni parametri koji ne postoje u 2.x, eksplicitni `include` pravila uklonjen jer ih `phpstan/extension-installer` već učitava). Baseline regenerisan (jedan fajl, `phpstan-baseline-port.neon` spojen) zbog strožih pravila 2.x/Larastan; to je dug, ne dokaz čistog koda.
- `bootstrap/cache/{packages,services}.php` su u repou praćeni, što uzrokuje pad bootstrap-a pri promjeni paketa; osvježeni.

## Šta ova odluka NE radi

- Ne uklanja ostale nekorištene pakete i ne premješta Filament resurse u v4 strukturu direktorija.
- Stack je sada 12/4 kako dokumentuju `AGENTS.md` i README; tabela "Kontekst" gore opisuje stanje PRIJE nadogradnje.

## Pitanja za vlasnika

1. Prihvata li se opcija 1 i koji je prozor (prije faze 3, preporučeno)?
2. Koji od nekorištenih paketa se planira koristiti uskoro (npr. `cashier` za pretplate, `dompdf` za certifikate)? Samo njih zadržati.
3. Da li je prihvatljiv period bez razvoja funkcija tokom koraka 2 (3–6 dana)?
