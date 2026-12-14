# Geo: integracija u ovom repou

Opšti opis modula: `docs/GEO.md`.

## Šta je povezano (Moj Veterinar)

* Migracija `0130_01_01_000002_add_city_id_to_address_tables`: opcioni `city_id` na `organizations`, `owners`, `farms`, `directory_profiles` (tekstualna kolona `city` ostaje).
* Filament forme: organizacija (platforma), vlasnik, farma, profil imenika koriste `GeoFields::city()` (lista + slobodan unos).
* Imenik: kad se profilu izabere grad iz liste (`city_id`), model `DirectoryProfile` postavlja kanonski naziv, `city_slug`, `country_code`, entitet (`RS`/`FBiH`/`BD`) i kanton; javni API imenika prima i `city_id` (`GET /api/.../directory?city_id=`), uz postojeći tekstualni `city` filter.
* `db/schema.sql` je regenerisan (`scripts/dump-schema.sh`); geo tabele su u `NO_TENANT_DATA` u `ChildTableAndPolicyInventoryTest`.
* Backfill: `php artisan geo:backfill owners --country-column=country_code` (pokrenuti ulogom koja zaobilazi RLS), isto za `organizations`, `farms`, `directory_profiles`.
