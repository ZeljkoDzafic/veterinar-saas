# Plan implementacije

## Arhitekturni stil

Modularni monolit u Laravelu, sa jasno odvojenim domenima i eventima. Ovo smanjuje operativni trošak MVP-a, a ostavlja granice za izdvajanje searcha, notifikacija, AI trijaže, imaginga i laboratorijskih integracija.

## Tenancy

Shared database/shared schema sa `organization_id` na tenant-owned tabelama. Globalni identiteti (`users`, `animal_identities`, `owners`, `providers`) ne pripadaju jednom tenantu. Klinički zapisi uvijek imaju `organization_id` i `animal_identity_id`.

Zaštita:
- Laravel middleware postavlja tenant context;
- Policies/Gates provjeravaju članstvo i dozvolu;
- global scopes su pomoć, ne jedina zaštita;
- PostgreSQL Row Level Security uvodi se za najosjetljivije tabele prije produkcije;
- svaki cross-tenant read traži aktivan grant.

## Booking algoritam

1. Odredi uslugu i procijenjeno trajanje (po tipu usluge: consultation/surgery/hospitalization/emergency).
2. Filtriraj pružaoce po lokaciji, angažmanu, specijalnosti i kompetenciji za vrstu životinje.
3. Izračunaj njihove intervale dostupnosti iz `engagement_schedules`.
4. Presijeci sa radnim vremenom lokacije (`location_opening_hours`, u timezone-u lokacije) i dostupnošću prostorije/opreme (`rooms`/`equipment`).
5. Oduzmi blokade i odsustva (`location_closures`, `provider_absences`), postojeće termine (`provider_busy_intervals`, `appointment_resources`), hospitalizaciju (zauzeti keneli) i buffere.
6. Ponudi slot ili waitlist.
7. Pri rezervaciji ponovo provjeri unutar transakcije.
8. Hitni kanal može koristiti rezervisane slotove (`services.emergency_reserve_slots_per_day`) koje javni booking ne vidi.

`appointments` koriste `tstzrange`; obavezni resursi se rezervišu u `appointment_resources` uz exclusion constraint nad resursom i vremenskim rasponom.

## Geo pretraga

MVP koristi PostgreSQL ekstenzije `cube` i `earthdistance` nad `ll_to_earth(latitude, longitude)`, uz GiST indeks za brzu pretragu po radijusu. Razlog za ne-PostGIS izbor u MVP-u: `cube`/`earthdistance` je contrib ekstenzija koja je već dio `postgres:17-alpine` image-a, dok bi PostGIS tražio izmjenu image-a i dodatnu operativnu površinu; MVP scope (distanca, radijus, "blizu mene") ne treba poligone, isochrone ni napredne prostorne upite. PostGIS ostaje jasan upgrade put ako produkt zatraži teritorije pokrivenosti, izohrone dostupnosti ili napredne prostorne analize.

Koordinate vlasnika su tranzijentne — koriste se samo za izračun distance u trenutku upita i nikad se ne persistuju ni ne loguju. Koordinate lokacija se geokodiraju iz javne adrese i persistuju (`geocode_status`, `latitude`, `longitude`). Javni direktorijum je keširljiv (TTL 60 s) uz rate limit po IP/sesiji; medicinski odgovori i dalje idu sa `Cache-Control: no-store`.

## Radno vrijeme i zatvaranja

Dostupnost se računa kao presjek pozitivnih intervala (`location_opening_hours`, `engagement_schedules`, `emergency_duty_shifts`) minus unija negativnih intervala (`location_closures`, `provider_absences`, postojeći termini, hospitalizacija). Timezone je vezan za lokaciju (`locations.timezone`), ne za korisnika koji upisuje raspored — DST prelaz je poznat rizik i mora biti pokriven property-based testovima, ne ručnim provjerama. Dežurne smjene (`emergency_duty_shifts`) koriste `EXCLUDE USING gist` nad lokacijom i vremenskim rasponom kako se ne bi preklapale, uz podršku za smjenu koja prelazi ponoć.

Zatvaranje (`location_closures`) kreirano preko postojećih potvrđenih termina nikad ne otkazuje tiho: sistem prikazuje listu pogođenih termina i pokreće reschedule workflow kao domenski proces sa vlastitim eventom (npr. `AppointmentReschedulingRequested`), a osoblje donosi eksplicitnu odluku po terminu.

## Klinički model

Event-oriented: encounter je kontekst posjete; SOAP bilješka, anestezija, kirurgija, hospitalizacija, vakcinacija su zasebni zapisi vezani za encounter. Svaki klinički zapis je verzionisan (`supersedes_id`) i potpisan. Brzi trenutni prikaz može se keširati/materializovati.

Vrste i rase su referentni podaci sa validacijskim rasponima za vitalne parametre.

## Dokumenti

Privatni S3 bucket, envelope encryption, kratkotrajni signed URL, checksum, malware status i retention policy. DICOM se u MVP-u čuva kao dokument; kasnije Orthanc gateway i web viewer za DICOM viewer.

## AI trijaža

Rules-first crvene zastavice (GDV, anafilaksija, disneja, urinarni zator, distocija, toksičnosti) + LLM strukturisanje slobodnog teksta. Izlaz prolazi JSON schema validaciju. Čuvaju se model/version, prompt template version, ulazni sažetak, izlaz i ljudska korekcija. Nema autonomne dijagnoze ni terapije.

## Deployment

- Hetzner Cloud privatna mreža;
- Coolify za deploy;
- odvojeni app, worker i scheduler procesi;
- managed ili HA PostgreSQL sa PITR;
- Redis;
- object storage u EU/EEA ili pravno odobrenoj regiji;
- Cloudflare opcionalno samo za javni frontend, bez cacheiranja medicinskih odgovora;
- staging sa sintetičkim podacima.

## Faze

`P` je namespace za produktne faze (P0–P4) i ne miješa se sa radnim fazama dokumentacije (Faza 2C i slično) koje opisuju tok pisanja specifikacije, ne redoslijed isporuke proizvoda.

### P0 — Discovery i compliance (3–4 sedmice)

Intervjui 10–15 ordinacija/bolnica (različite vrste: male životinje, ekskotične, konji, poljoprivredne, mešovite), mapiranje obaveznih obrazaca po entitetima BiH/region (veterinarska uprava, fiefdšani), DPIA, threat model, prototip booking/klinickog zapisa/vakcinacije.

### P1 — Ordinacijski MVP (14–18 sedmica)

Tenant, korisnici, vlasnici, životinje, vrste/rase, klinički zapis (SOAP, anestezija, kirurgija), hospitalizacija, vakcinacija, dokumenti, raspored, prostorije/oprema, indirektni booking sa tipovima usluga, podsjetnici (termini, vakcinacija, lijekovi), audit. Radno vrijeme lokacije i zatvaranja ulaze u P1 jer su uslov za booking.

### P2 — Portal i marketplace (10–12 sedmica)

Vlasnički identitet, povezivanje, saglasnosti, pretraga, javni profili, recenzije, online zahtjevi. Javni direktorijum, geo pretraga, hitna pomoć, jezici usluge, vrste životinja u direktorijumu ulaze u P2, nadograđujući se na radno vrijeme i zatvaranja iz P1.

### P3 — Komercijalizacija i integracije (10–14 sedmica)

Pretplate, naplata, analitika, onboarding/migracije, API, SLA, mobilni PWA, laboratorijski adapteri (IDEXX, Antech, lokalni), apoteka integracije, fiskalizacija 4 jurisdikcije (FBiH/RS/Srbija/MK).

### P4 — Regionalno i napredno (nastavak)

DICOM/PACS, napredna analitika, AI imaging (radiologija), telemedicina, wellness planovi, referral management, multi-location group management, nacionalni registri mikročipova.

## Test strategija

- unit testovi domena;
- policy i tenant-isolation testovi;
- property-based test intervala i DST prelaza;
- integration test object storagea, notifikacija, laboratorijskih adaptera;
- Playwright E2E za klinički zapis, booking, saglasnost, povlačenje, vakcinacija, hospitalizacija;
- security testovi OWASP ASVS;
- restore drill i incident tabletop;
- property-based testovi radnog vremena i DST prelaza;
- geo korektnost distance i "otvoreno sada";
- safety test da crvena zastavica uvijek vrati telefonski kontakt hitne službe;
- testovi validacije vitalnih parametara po vrsti;
- testovi doziranja lijekova po kg;
- testovi batch tracking vakcina.

## Struktura repoa (monorepo)

```
veterinar-saas/
├── platform/                 # Laravel 12 aplikacija
│   ├── app/
│   │   ├── Domain/
│   │   │   ├── Identity/        # users, providers, provider_profiles, licenses
│   │   │   ├── Tenancy/         # organizations, locations, memberships, rooms
│   │   │   ├── ClientPatient/   # owners, animal_identities, species, breeds
│   │   │   ├── Clinical/        # encounters, soap_notes, anesthesia, surgery, hospitalization
│   │   │   ├── Preventive/      # vaccinations, deworming, preventive_treatments
│   │   │   ├── Scheduling/      # services, appointments, availability, triage
│   │   │   ├── Sharing/         # consent, practice_relationships, audit
│   │   │   ├── Documents/       # documents, document_links
│   │   │   ├── Commercial/      # price_items, invoices, payments, subscriptions
│   │   │   ├── Marketplace/     # public_profiles, reviews
│   │   │   ├── Directory/       # location_geo, location_species, opening_hours
│   │   │   ├── Emergency/       # duty_shifts, routing_logs
│   │   │   ├── Availability/    # schedules, closures, absences
│   │   │   └── Inventory/       # inventory_items, movements
│   │   ├── Filament/
│   │   │   ├── Platform/        # platform admin panel
│   │   │   └── Practice/        # practice panel (ordinacija)
│   │   ├── Http/Controllers/
│   │   │   ├── Public/          # javni API (/public/*)
│   │   │   ├── Portal/          # vlasnički portal
│   │   │   └── Webhooks/        # lab, pharmacy, payment callbacks
│   │   └── Support/
│   │       ├── Authorization/   # AccessEvaluator, RolePermissionMap, Purpose
│   │       └── Audit/           # automatski audit čitanja osjetljivih modela
│   ├── database/migrations/
│   ├── db/schema.sql
│   ├── config/
│   ├── routes/
│   └── tests/
├── mobile/                     # Flutter vlasnički aplikacija
│   ├── lib/
│   │   ├── screens/
│   │   │   ├── directory_screen.dart      # pretraga ordinacija po vrsti
│   │   │   ├── emergency_screen.dart      # hitna pomoć
│   │   │   ├── portal_screen.dart         # moji termini, životinje, vakcinacije
│   │   │   ├── practice_detail_screen.dart
│   │   │   ├── animal_detail_screen.dart  # zdravstvena kartica životinje
│   │   │   ├── vaccination_screen.dart    # digitalni certifikat
│   │   │   └── medication_screen.dart     # lijekovi, podsjetnici
│   │   ├── models/
│   │   ├── api/
│   │   ├── theme/
│   │   └── l10n/
│   └── pubspec.yaml
├── docs/
│   ├── architecture/adr/
│   ├── product/
│   ├── market/
│   ├── legal/
│   ├── operations/
│   ├── agents/RECIPES.md
│   ├── design/
│   └── security/
├── .specify/
│   ├── specs/001-core-platform/
│   ├── specs/002-practice-experience/
│   └── memory/constitution.md
├── docker-compose.yml
├── docker-compose.prod.yml
├── .github/workflows/
└── README.md
```

## Ključne razlike u domenima (vs. dental-saas)

| DentalHub domen | Veterinar-SAAS domen | Napomena |
|---|---|---|
| `Clinical` (odontogram, tooth_events) | `Clinical` + `Preventive` + `Hospitalization` | Anestezija, kirurgija, hospitalizacija su novi agregati |
| `Patient` (patient_identities) | `ClientPatient` (owners + animal_identities) | Vlasnik + životinje, vrsta/rasa, mikročip |
| Nema | `Species` / `Breeds` | Referentni podaci sa vitalnim rasponima |
| Nema | `Inventory` (lijekovi, batch, doziranje po kg) | Specifično za veterinarstvo |
| `Resources` (chairs) | `Resources` (rooms: exam/surgery/hospitalization/imaging) | Prostorije umjesto stolica |
| `Scheduling` (services) | `Scheduling` (services sa tipovima: surgery/hospitalization/emergency) | Tip usluge određuje potrebne resurse |
| Nema | `Emergency` (duty_shifts sa 24/7 pokrivenošću) | Hitna veterinarska služba |
| Nema | `Directory` (location_species) | Filtar po vrsti životinje |