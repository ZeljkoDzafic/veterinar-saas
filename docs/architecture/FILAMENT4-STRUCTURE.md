# Filament 4: struktura direktorija resursa (odluka: odgođeno)

Status: **odgođeno namjerno**, ne zaboravljeno. Ovo nije ADR (ADR-0014 već pokriva izbor Laravel 12 / Filament 4); ovo je bilješka o stanju migracije.

## Stanje

Svi resursi (`app/Filament/{Platform,Practice}/Resources`, 42 resursa u Practice panelu) rade na Filament 4 API-ju (`Filament\Schemas\Schema`, `recordActions`, `toolbarActions`, `TextColumn::badge()` umjesto uklonjenog/deprecated `BadgeColumn`). Ostala je **stara v3 struktura direktorija**: `XResource.php` uz folder `XResource/Pages` i `XResource/RelationManagers`, a `form()` i `table()` su definisani u samoj klasi resursa.

Filament 4 preporučuje (ne zahtijeva) strukturu `Xs/XResource.php`, `Xs/Pages/*`, `Xs/Schemas/XForm.php`, `Xs/Tables/XsTable.php`. Panel i dalje otkriva resurse preko `discoverResources`, pa stara struktura radi bez ograničenja.

## Zašto nije urađeno u ovoj iteraciji

- Čisto premještanje datoteka mijenja namespace svakog resursa, stranice i relation managera (42 resursa, više stotina klasa) i 8 testova koji ih referenciraju po imenu klase; jedna promašena referenca pada tek u izvršavanju Livewire stranice.
- Razdvajanje `form()`/`table()` u `Schemas`/`Tables` klase nije mehaničko: resursi dijele pomoćne metode, a dio tabela koristi zatvaranja nad `static::` metodama.
- Nema korisničke ni sigurnosne koristi; koristi su samo konvencija i lakše čitanje.
- Rizik se ne isplati dok traje rad na funkcionalnostima: tenant-izolacijski i Livewire testovi bi pokrili većinu, ali bi svaka paralelna grana imala konflikte pri spajanju.

## Preporučeni postupak kad dođe vrijeme

1. Nakon zadnjeg većeg merge-a (bez otvorenih grana koje diraju `app/Filament`).
2. Jedan resurs po commitu, počevši od najmanjeg (`RoomResource`), pa `php artisan test --filter=Filament` i `vendor/bin/phpstan analyse` poslije svakog.
3. Prvo samo `git mv` + namespace (nema promjene ponašanja), tek onda izdvajanje `Schemas`/`Tables`.
4. `phpstan.neon` trenutno isključuje `app/Filament/**/Resources/**` iz analize; poslije selidbe izbaciti to isključenje i popraviti nalaze.

## Provjera 2026-12-13

Ponovo razmotreno u grani `feat/finish-all` i **ostaje odgođeno**: postupak iznad traži trenutak bez otvorenih grana koje diraju `app/Filament`, a u repou je tada bilo petnaestak otvorenih radnih grana (git worktree) sa izmjenama panela. Premještanje 40+ resursa (i novih `LostPetReportResource`, `WaitlistResource`, `DepositsPackagesReportPage`) u toj situaciji bi proizvelo konflikte pri svakom spajanju bez ikakve korisničke koristi. Preduslov za izvođenje: sve otvorene grane spojene, zatim jedan resurs po commitu.
