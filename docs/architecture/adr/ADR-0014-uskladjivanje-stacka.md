# ADR-0014: Usklađivanje stacka (Laravel 11 / Filament 3.3 naspram dokumentovanog 12 / 4)

- Status: **PRIJEDLOG** (čeka odluku vlasnika proizvoda; ovo je preporuka za ljudski pregled, ne definitivan zaključak)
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

## Šta ova odluka NE radi

- Ne mijenja ništa u ovoj grani: `composer.json` i zaključani paketi su netaknuti.
- Ne mijenja `AGENTS.md` ni Ustav. Dok ADR nije prihvaćen, "stack zaključan 12/4" ostaje cilj, a stvarno stanje je 11/3.3 (ovaj ADR i audit to bilježe).

## Pitanja za vlasnika

1. Prihvata li se opcija 1 i koji je prozor (prije faze 3, preporučeno)?
2. Koji od nekorištenih paketa se planira koristiti uskoro (npr. `cashier` za pretplate, `dompdf` za certifikate)? Samo njih zadržati.
3. Da li je prihvatljiv period bez razvoja funkcija tokom koraka 2 (3–6 dana)?
