# Filament 4: struktura direktorija resursa (odluka: izvedeno)

Status: **izvedeno 13. 12. 2026** (korak 1 postupka: premještanje bez promjene ponašanja). Ovo nije ADR (ADR-0014 već pokriva izbor Laravel 12 / Filament 4); ovo je bilješka o stanju migracije.

## Stanje

Svi resursi su premješteni na Filament 4 raspored direktorija: `Resources/Xs/XResource.php`, `Resources/Xs/Pages/*`, `Resources/Xs/RelationManagers/*`, `Resources/Xs/Widgets/*` (26 resursa u Practice panelu i 4 u Platform panelu, 141 klasa). Premještanje je uradila skripta (`git mv` + prepravka imenskih prostora i `use` linija u `app/`, `tests/`, `config/`, `routes/`, `resources/`); imena klasa se NISU mijenjala, samo imenski prostori i putanje. Panel i dalje otkriva resurse preko `discoverResources` (rekurzivno).

Verifikacija: svaka PHP klasa pod `app/Filament` se učitava i svaki njen `use App\...` se razrješava (provjera preko autoloadera), Filament i tenant-izolacijski testovi, potpuni test suite, Pint, PHPStan (baseline ne raste; putanje dva baseline unosa prepravljene).

Usput je nađena i ispravljena postojeća greška: `ClinicalRecordResource/Pages/ViewClinicalRecord.php` je uvozio nepostojeću klasu `...\Pages\Forms\Components\Textarea` umjesto `Filament\Forms\Components\Textarea` (pukla bi tek pri otvaranju akcije ispravke; PHPStan taj direktorij ne analizira).

## Šta NIJE urađeno (korak 3 postupka)

Razdvajanje `form()`/`table()` u `Schemas/XForm.php` i `Tables/XsTable.php` klase. Nije mehaničko (resursi dijele pomoćne metode, dio tabela koristi zatvaranja nad `static::`), nema korisničke ni sigurnosne koristi, pa ostaje po potrebi, jedan resurs po commitu.

## PHPStan

`phpstan.neon` je prije isključivao `app/Filament/**/Resources/**/*.php`, što u stvari nije obuhvatalo klase resursa koje su ležale direktno u `Resources/`. Isključenje je sada izričito za `Pages`, `RelationManagers` i `Widgets` resursa (uklanjanje cijelog isključenja daje ~40 nalaza u Livewire stranicama, koji traže `@var` tipove; to je posao za sebe).
