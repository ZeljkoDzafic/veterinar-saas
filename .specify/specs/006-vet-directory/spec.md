# Spec 006: Imenik veterinara u BiH (nepreuzeti profili, preuzimanje, ispravke)

Moj Veterinar je i javni imenik veterinarskih ambulanti, stanica, klinika i apoteka u Bosni i Hercegovini. Proširuje postojeći direktorijum (`directory_listings`, `/api/public/practices`, geolokacija ordinacija); ne zamjenjuje ga.

## Scenariji
1. Posjetilac (vlasnik kućnog ljubimca) traži veterinara po gradu, vrsti ustanove, vrsti životinja, hitnoj službi i radu vikendom; otvara profil sa kontaktom i JSON-LD podacima.
2. Poljoprivrednik ulazi na `/imenik/poljoprivrednici` (stoka, velike životinje, terenske posjete, veterinarske stanice).
3. Ustanova koja nije u sistemu ima "nepreuzet" profil: javni, minimalni podaci, jasno označen da ga ustanova nije potvrdila, sa vezom "Ovo je vaša ambulanta? Preuzmi profil".
4. Ustanova šalje zahtjev za preuzimanje. Provjera: (a) 6-cifreni kod poslat na JAVNI e-mail ustanove iz profila (važi 30 min, 5 pokušaja), ili (b) ručna verifikacija platform admina ako profil nema javni e-mail. Nakon odobrenja kreira se organizacija (status `pending`), nalog administratora (ako ne postoji; lozinku postavlja korisnik preko reset linka) i profil postaje `claimed`.
5. Bilo ko, bez naloga, šalje zahtjev za ispravku ili uklanjanje. Uklanjanje odmah skriva profil (`hidden`) do pregleda; admin ga ukloni (`removed`) ili vrati.
6. Outreach prema ustanovama je isključivo ručan, odluka vlasnika proizvoda. Sistem NE šalje automatske marketinške poruke ustanovama; jedini izlazni mail je kod za preuzimanje, kao odgovor na zahtjev.

## Autorizacija (RLS)
- `directory_profiles`, `directory_claim_requests`, `directory_correction_requests` su globalne tabele (bez `organization_id`, ne ulaze u `tenant-tables.php`), FORCE RLS.
- Javnost čita samo profile sa statusom `active` ili `claimed`. Zahtjevi su nevidljivi svima osim platform adminu (`app.is_platform_admin`). Pisanje: platform admin ili `SystemContext` (javni zahtjevi), svaka upotreba je u `SystemContextUsageTest::REVIEWED`.
- Koordinate posjetioca se ne šalju serveru: "najbliži grad" se računa u pregledniku nad centrima gradova (`DirectoryCities`).

## Model podataka
`directory_profiles` (slug, name, kind: ambulance|station|pharmacy|clinic, entity, canton, city, city_slug, address, phone, email, website, working_hours, serves_pets, serves_livestock, has_emergency, open_weekends, field_visits, status, claimed_organization_id, claimed_at), `directory_claim_requests`, `directory_correction_requests`. Migracija `0060_01_01_000060`.
Seed: `database/data/vet_directory_bih.csv` (javni poslovni podaci, bez izvora/datuma u modelu), uvoz `php artisan directory:import` (idempotentan; ne dira preuzete/skrivene/uklonjene profile).

## Audit
`directory.claim.requested|code_verified|approved|rejected`, `directory.correction.requested|applied|dismissed` (bez e-pošte, telefona, koda).

## Acceptance
Testovi `tests/Feature/Directory/VetDirectoryTest.php`: seed/idempotentnost, javne strane i filteri, sitemap/robots, tok preuzimanja sa kodom i ručni tok, zaključavanje koda, ispravka/uklanjanje bez naloga, honeypot, RLS pod aplikacijskom ulogom, paritet lang ključeva.

## Plan migracije
Aditivno: tri nove tabele; bez izmjena postojećih. Uvoz seed-a pokreće vlasnik proizvoda (`php artisan directory:import`).
