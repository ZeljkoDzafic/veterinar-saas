# Izvršivi backlog

> NAPOMENA (2026-12-13): kolone `Status` i tabela `Završeno` ispod nikad nisu održavane (sve `[ ]`, `0`), a velik dio ovih kartica je u stvarnosti izgrađen (vidi `004-competitive-parity/tasks.md`, `CHANGELOG.md` i testove). Kartica-po-kartica provjera nije urađena; ne čitati `[ ]` kao "nije napravljeno". Pouzdan izvor stanja je 004, FAZA 8, tabela razvrstavanja.

Ovaj fajl je namijenjen i ljudima i AI agentima koji rade na Veterinar-SAAS-u. Svaki task ispod je kartica: samodovoljna jedinica rada koja navodi šta treba uraditi, gdje, po kojem pravilu i kako provjeriti da je gotovo. Agent koji radi na jednom tasku **ne mora čitati nijedan drugi fajl osim onih navedenih u polju Spec** te kartice. Opšta pravila rada (model routing, šta se ne dira, kako se radi task, jezik) su u [`../../../AGENTS.md`](../../../AGENTS.md) i moraju se poštovati bez izuzetka — ovaj fajl ne ponavlja ta pravila, samo ih primjenjuje po tasku.

## Kako čitati karticu

| Polje | Značenje |
|---|---|
| **Prioritet** | `P0` ili `P1`, izvedeno iz prioriteta user storyja u `spec.md` na koju se task veže. `P0` = uslov za bezbjedan rad platforme (uključuje ustavne zahtjeve kao hitna pomoć i radno vrijeme). `P1` = vrijedno, ali platforma je bezbjedna i upotrebljiva i bez toga u prvoj isporuci. |
| **Faza** | Produktna faza `P0`–`P4` iz `plan.md` (Discovery/compliance, Ordinacijski MVP, Portal i marketplace, Komercijalizacija, Regionalno i napredno). |
| **Zavisi od** | ID-jevi taskova koji moraju biti gotovi (ili bar imati potrebnu podlogu) prije ovog, ili `—` ako nema tvrde zavisnosti. |
| **Fajlovi** | Konkretne putanje ili glob obrasci koje task dira. Ako fajl/direktorijum još ne postoji na disku, to je namjerno — nastaje kao dio taska. |
| **Spec** | Markdown dokument(i) koji sadrže zahtjev — jedini dodatni fajlovi koje agent treba otvoriti. |
| **Model** | `jeftiniji` ili `jak`, direktno prema model routing tabeli u `AGENTS.md`. `jak`: task dira Policy klase/authz pravila, tenant izolaciju ili RLS politiku, booking transakciju ili exclusion constraint logiku, consent grant/revoke ili purpose check, AI trijažu/red-flag pravila/hitno rutiranje, ili bilo šta u `access_audit_logs`. Sve ostalo je `jeftiniji`. |
| **Acceptance** | 2–4 provjerljive tvrdnje, ne opis posla — najčešće preuzete direktno iz acceptance kriterija odgovarajućeg user storyja u `spec.md`. |
| **Verify** | Jedna komanda koja se stvarno može pokrenuti da se acceptance provjeri. |
| **Status** | `[ ]` nezavršeno, ili `[x] završeno u Fazi X` ako je stvarno napravljeno na disku. |

## Mapa grupa

| Grupa | Naslov | Produktna faza | Broj taskova | Završeno |
|---|---|---|---|---|
| T0 | Osnova | P0 | 5 | 0 |
| T1 | Organizacije i pružaoci | P1 | 10 | 0 |
| T2 | Vlasnici i životinje | P1 | 8 | 0 |
| T3 | Vrste i rase | P1 | 4 | 0 |
| T4 | Klinički zapis | P1 | 10 | 0 |
| T5 | Preventivna medicina | P1 | 5 | 0 |
| T6 | Scheduling | P1 | 7 | 0 |
| T7 | Hospitalizacija | P1 | 6 | 0 |
| T8 | Inventar | P1 | 4 | 0 |
| T9 | Pacijentski portal i consent | P2 | 6 | 0 |
| T10 | Marketplace i direktorijum | P2 | 6 | 0 |
| T11 | AI trijaža | P2 | 5 | 0 |
| T12 | Hitna pomoć | P2 | 6 | 0 |
| T13 | Dostupnost, zatvaranja i odsustva | P1 | 7 | 0 |
| T14 | Jezici i lokalizacija | P2 | 5 | 0 |
| T15 | Produkcija | P1 | 6 | 0 |
| **Ukupno** | | | **100** | **0** |

---

## T0 — Osnova

### T001 — Kreirati Laravel aplikaciju i Docker Compose

- **Prioritet:** P0
- **Faza:** P0
- **Zavisi od:** —
- **Fajlovi:** `composer.json`, `bootstrap/app.php`, `config/*.php`, `docker-compose.yml`, `.env.example`
- **Spec:** [plan.md — Deployment](plan.md), [quickstart.md](quickstart.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `docker compose up -d` pokreće `app`, `worker`, `scheduler`, `postgres`, `redis`, `minio`, `mailpit`, `clamav` bez greške;
  - `php artisan --version` vraća Laravel 12 (PHP 8.4).
- **Verify:** `docker compose up -d && docker compose exec app php artisan --version`
- **Status:** [ ]

### T002 — Uvesti module i coding standards

- **Prioritet:** P0
- **Faza:** P0
- **Zavisi od:** T001
- **Fajlovi:** `app/Domain/*/.gitkeep`, `pint.json`, `phpstan.neon`
- **Spec:** [plan.md — Arhitekturni stil](plan.md), [../../../AGENTS.md](../../../AGENTS.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `app/Domain/` sadrži direktorijume: Identity, Tenancy, ClientPatient, Clinical, Preventive, Hospitalization, Scheduling, Marketplace, Consent, Billing, Documents, Directory, Emergency, Availability, Inventory;
  - `vendor/bin/pint --test` i `vendor/bin/phpstan analyse` prolaze na praznom skeletonu.
- **Verify:** `docker compose exec app vendor/bin/pint --test && docker compose exec app vendor/bin/phpstan analyse`
- **Status:** [ ]

### T003 — Postaviti CI: Pint, PHPStan, PHPUnit, migration test, secret scan

- **Prioritet:** P0
- **Faza:** P0
- **Zavisi od:** T001, T002
- **Fajlovi:** `.github/workflows/ci.yml`
- **Spec:** [../../../AGENTS.md](../../../AGENTS.md), [../../../docs/agents/RECIPES.md](../../../docs/agents/RECIPES.md)
- **Model:** jeftiniji
- **Acceptance:**
  - job `quality` pokreće Pint, PHPStan (level max) i PHPUnit;
  - job `database` migrira i primjenjuje `db/schema.sql` u dvije baze i upoređuje strukturu (schema drift check);
  - job `secrets` pokreće gitleaks.
- **Verify:** `ručni pregled: .github/workflows/ci.yml ima jobove quality, database i secrets`
- **Status:** [ ]

### T004 — Postaviti tenant middleware, policy bazu i audit event

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T001, T002, T003
- **Fajlovi:** `app/Http/Middleware/` (tenant context), `app/Policies/`, `app/Domain/Tenancy/*`, poziv `SET LOCAL veterinaryhub.organization_id`
- **Spec:** [plan.md — Tenancy](plan.md), [../../../AGENTS.md](../../../AGENTS.md), [../../../docs/architecture/adr/0007-shared-schema-tenancy-i-rls.md](../../../docs/architecture/adr/0007-shared-schema-tenancy-i-rls.md), [../../../docs/security/SECURITY-PRIVACY.md](../../../docs/security/SECURITY-PRIVACY.md)
- **Model:** jak
- **Acceptance:**
  - svaki tenant-scoped zahtjev postavlja `veterinaryhub.organization_id` prije bilo kog upita;
  - global scope postoji kao ergonomija, ali policy sloj je stvarna zaštita;
  - osnovni audit event (login/pristup) upisuje se u `access_audit_logs`.
- **Verify:** `docker compose exec app php artisan test --filter=TenantScopeTest`
- **Status:** [ ]

### T005 — Kreirati Filament Platform i Practice panele

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T004
- **Fajlovi:** `app/Filament/Platform/*`, `app/Filament/Practice/*`
- **Spec:** [../../../docs/agents/RECIPES.md](../../../docs/agents/RECIPES.md)
- **Model:** jeftiniji
- **Acceptance:**
  - Platform panel dostupan za platform admin resurse (organizacije, licence, moderacija, vrste/rase);
  - Practice panel dostupan za osoblje ordinacije i tenant-scoped je po aktivnoj organizaciji;
  - nijedan resurs nije istovremeno u oba panela bez razloga.
- **Verify:** `docker compose exec app php artisan test --filter=StaffLoginTest|PlatformOrganizationResourceTest`
- **Status:** [ ]

---

## T1 — Organizacije i pružaoci

### T101 — Organizacije, lokacije, prostorije i oprema

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T004
- **Fajlovi:** `app/Domain/Tenancy/*` (Organization, Location), `app/Domain/Tenancy/*` (Room), `app/Domain/Inventory/*` (Equipment), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-01](spec.md), [../../../db/schema.sql](../../../db/schema.sql)
- **Model:** jeftiniji
- **Acceptance:**
  - jedna organizacija može imati više lokacija;
  - prostorija pripada tačno jednoj lokaciji i ima tip (`exam`, `surgery`, `hospitalization`, `imaging`, `lab`, `treatment`, `isolation`, `recovery`, `dental`, `ultrasound`, `endoscopy`);
  - deaktivirana prostorija ne ulazi u nove slotove;
  - promjene organizacije/lokacije/prostorije se audituju.
- **Verify:** `docker compose exec app php artisan test --filter=PracticeLocationRoomResourceTest`
- **Status:** [ ]

### T102 — Globalni veterinarian profil i organization engagements

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101
- **Fajlovi:** `app/Domain/Identity/*` (Provider), `app/Domain/Tenancy/*` (ProviderEngagement)
- **Spec:** [spec.md — US-02](spec.md), [../../../db/schema.sql](../../../db/schema.sql)
- **Model:** jeftiniji
- **Acceptance:**
  - veterinarian ima jedan `providers` zapis (globalni identitet) i po jedan `provider_engagements` zapis po ordinaciji;
  - angažman ima period važenja (`starts_on`/`ends_on`), ulogu (`vet`, `vet_technician`, `surgeon`, `anesthesiologist`, `specialist`), specijalnosti i lokaciju.
- **Verify:** `docker compose exec app php artisan test --filter=PracticeProviderEngagementResourceTest`
- **Status:** [ ]

### T103 — Uloge, specijalnosti, kompetencije i radno vrijeme

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101, T102
- **Fajlovi:** `app/Policies/*`, `app/Domain/Tenancy/*` (Membership), `app/Domain/Availability/*` (EngagementSchedule)
- **Spec:** [spec.md — US-02](spec.md), [FR-002](spec.md), [../../../docs/security/SECURITY-PRIVACY.md](../../../docs/security/SECURITY-PRIVACY.md)
- **Model:** jak
- **Acceptance:**
  - `organization_memberships.role` + `permissions` definišu šta uloga smije, provjereno kroz Policy;
  - prava i podaci se računaju u aktivnom tenant kontekstu;
  - specijalnosti (`providers.specialties`) i kompetencije filtriraju koji pružaoc može izvršiti koju uslugu (npr. surgeon za kirurgiju, anesthesiologist za anesteziju).
- **Verify:** `docker compose exec app php artisan test --filter=RolePermissionMapTest`
- **Status:** [ ]

### T104 — Odsustva i cross-practice busy mask

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T102, T103
- **Fajlovi:** `app/Domain/Availability/*` (ProviderAbsence)
- **Spec:** [spec.md — US-02, US-15](spec.md), [../../../docs/product/AVAILABILITY-CLOSURES.md](../../../docs/product/AVAILABILITY-CLOSURES.md)
- **Model:** jak
- **Acceptance:**
  - odsustvo u ordinaciji A se u ordinaciji B prikazuje samo kao neproziran "zauzeto", i to samo uz `cross_practice_shared = true`;
  - bez saglasnosti, ordinacija B ne vidi ništa o angažmanu u ordinaciji A;
  - javni profil ne otkriva razlog odsustva.
- **Verify:** `docker compose exec app php artisan test --filter=CrossPracticeBusyMaskTest`
- **Status:** [ ]

### T105 — Tenant isolation test suite

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101, T102, T103, T104
- **Fajlovi:** `tests/Feature/TenantIsolation/*`
- **Spec:** [../../memory/constitution.md](../../memory/constitution.md), [../../../docs/agents/RECIPES.md](../../../docs/agents/RECIPES.md)
- **Model:** jak
- **Acceptance:**
  - test dokazuje da korisnik iz ordinacije A ne može čitati ni mijenjati red čiji `organization_id` pripada ordinaciji B;
  - test pokriva bar `organization_animal_records`, `encounters`, `appointments`, `hospitalization_records`, `anesthesia_records`, `surgery_records`.
- **Verify:** `docker compose exec app php artisan test --filter=TenantIsolation`
- **Status:** [ ]

### T106 — Profesionalni profil: fotografija, biografija, titule, jezici i iskustvo

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T102
- **Fajlovi:** `app/Domain/Identity/*` (ProviderProfile), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-02A](spec.md), [FR-013](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - jedan veterinarian ima jedan globalni `provider_profiles` zapis sa biografijom, fotografijom, titulom i godinama iskustva;
  - usluge, cijene i raspored ostaju vezani za angažman, ne za globalni profil.
- **Verify:** `docker compose exec app php artisan test --filter=PracticeProviderProfileResourceTest`
- **Status:** [ ]

### T107 — Licence, regulator, dokaz, verifikacija, istek i suspenzija

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T106
- **Fajlovi:** `app/Domain/Identity/*` (ProviderLicense), `app/Filament/Platform/Resources/*`
- **Spec:** [spec.md — US-02A](spec.md), [FR-014](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - veterinarian može imati više licenci, svaka sa regulatorom, državom, izdavanjem, istekom i statusom;
  - kritične tvrdnje nisu javne prije statusa `verified`;
  - svaka izmjena licence i verifikacije se audituje.
- **Verify:** `docker compose exec app php artisan test --filter=PlatformProviderLicenseResourceTest`
- **Status:** [ ]

### T108 — Obrazovanje, certifikati, članstva

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T106
- **Fajlovi:** `app/Domain/Identity/*` (ProviderEducation, ProviderCredential)
- **Spec:** [spec.md — US-02A](spec.md), [FR-013](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `provider_education` i `provider_credentials` čuvaju tip, ustanovu/izdavača, datume i status verifikacije;
  - certifikat/članstvo se prikazuje javno samo kad je `public = true` i verifikovan.
- **Verify:** `docker compose exec app php artisan test --filter=ProviderCredential`
- **Status:** [ ]

### T109 — Public profile preview i field-level visibility

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T106, T107, T108
- **Fajlovi:** `app/Policies/ProviderProfilePolicy.php`, `app/Domain/Identity/*` (field_visibility)
- **Spec:** [spec.md — US-02A](spec.md), [FR-015](spec.md)
- **Model:** jak
- **Acceptance:**
  - veterinarian vidi preview svog javnog profila prije objave;
  - `provider_profiles.field_visibility` kontroliše koja polja su javna, vlasnička, ordinacijska ili interna;
  - interni podaci se nikad ne serijalizuju u javni odgovor.
- **Verify:** `docker compose exec app php artisan test --filter=ProviderProfileVisibility`
- **Status:** [ ]

### T110 — Booking blokada za nevažeću licencu i expiry notifications

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T107, T602 (booking guard)
- **Fajlovi:** `app/Domain/Scheduling/*` (booking guard), `app/Console/Commands/*` (expiry notification job)
- **Spec:** [spec.md — US-02A](spec.md), [FR-014](spec.md)
- **Model:** jak
- **Acceptance:**
  - istekla ili suspendovana licenca zaustavlja novi javni booking za tog pružaoca;
  - obavještenje o skorom isteku se generiše prije `expires_on`.
- **Verify:** `docker compose exec app php artisan test --filter=LicenseBookingGuard`
- **Status:** [ ]

---

## T2 — Vlasnici i životinje

### T201 — Owner identity i tenant animal record

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T004, T101
- **Fajlovi:** `app/Domain/ClientPatient/*` (Owner, AnimalIdentity, OrganizationAnimalRecord)
- **Spec:** [spec.md — US-03](spec.md), [FR-003](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - vlasnik (owner) ima globalni zapis, može biti povezan sa `users` nalogom;
  - životinja ima jedan globalni `animal_identities` zapis sa vrstom, rasom, mikročipom;
  - svaka ordinacija koja je tretira ima svoj `organization_animal_records` zapis (`UNIQUE(organization_id, animal_identity_id)`).
- **Verify:** `docker compose exec app php artisan test --filter=AnimalIdentityAndDeduplicationTest`
- **Status:** [ ]

### T202 — Deduplikacija vlasnika i životinja sa ručnom potvrdom

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201
- **Fajlovi:** `app/Domain/ClientPatient/*` (OwnerMatchCandidate, AnimalMatchCandidate)
- **Spec:** [spec.md — US-03, edge case "dupli profil"](spec.md), [FR-003](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - sistem predlaže moguća dupliranja (po mikročipu, imenu vlasnika+telefonu) ali nikad automatski ne spaja;
  - spajanje zahtijeva eksplicitnu ljudsku potvrdu i audit trag.
- **Verify:** `docker compose exec app php artisan test --filter=AnimalIdentityAndDeduplicationTest`
- **Status:** [ ]

### T203 — Životinja: vrsta, rasa, spol, mikročip, težina, BCS, reproduktivni status

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201, T301 (species/breeds)
- **Fajlovi:** `app/Domain/ClientPatient/*` (AnimalIdentity)
- **Spec:** [spec.md — US-03, US-04](spec.md), [FR-023](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - obavezni podaci: `species_id`, `sex`, `date_of_birth_enc` ili `age_estimate`;
  - opcionali: `breed_id`, `microchip_enc`, `color_markings`, `reproductive_status`;
  - `weight_kg` i `body_condition_score` se ažuriraju na svakom pregledu;
  - `alerts_summary` prikazuje kritične alergije/upozorenja na vrhu kartona.
- **Verify:** `docker compose exec app php artisan test --filter=AnimalIdentityVitalSignsTest`
- **Status:** [ ]

### T204 — Vlasnik: kontakt, hitni kontakt, preferirani jezik, saglasnost za komunikaciju

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201
- **Fajlovi:** `app/Domain/ClientPatient/*` (Owner)
- **Spec:** [spec.md — US-03](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - šifrovano ime, kontakt, adresa, hitni kontakt;
  - `preferred_language` za komunikaciju;
  - `communication_consent` granularan (email, SMS, WhatsApp, push).
- **Verify:** `docker compose exec app php artisan test --filter=OwnerCommunicationTest`
- **Status:** [ ]

### T205 — Porodični profili: jedan vlasnik, više životinja

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201, T204
- **Fajlovi:** `app/Domain/ClientPatient/*` (Owner, AnimalIdentity), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-03](spec.md), [FR-009](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - vlasnik vidi sve svoje životinje na jednom mjestu;
  - portal dozvoljava prelazak između životinja;
  - starateljstvo (guardianship) za životinje bez vlasničkog naloga.
- **Verify:** `docker compose exec app php artisan test --filter=FamilyProfileTest`
- **Status:** [ ]

### T206 — Guardianship (starateljstvo) za životinje

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T201
- **Fajlovi:** `app/Domain/ClientPatient/*` (Guardianship)
- **Spec:** [spec.md — US-03](spec.md), [FR-003](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - životinja može imati staratelja (korisnik sa nalogom) bez vlasničkog odnosa;
  - `valid_range` za vremensko ograničenje starateljstva;
  - dokaz (evidence) za pravnu osnovu.
- **Verify:** `docker compose exec app php artisan test --filter=GuardianshipTest`
- **Status:** [ ]

### T207 — Mikročip registar integracija (priprema)

- **Prioritet:** P2
- **Faza:** P3
- **Zavisi od:** T201
- **Fajlovi:** `app/Domain/ClientPatient/*` (MicrochipRegistry), `app/Http/Controllers/Webhooks/*`
- **Spec:** [plan.md — P4](plan.md), [FR-012](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - webhook za primanje obavještenja o registriranim/azuriranim mikročipovima;
  - sinkronizacija s nacionalnim registrima (BiH, RS, Srbija, Crna Gora, Makedonija, Slovenija).
- **Verify:** `ručni pregled: webhook endpoint postoji i prima testni payload`
- **Status:** [ ]

### T208 — Umrla životinja i arhiva

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T201
- **Fajlovi:** `app/Domain/ClientPatient/*` (AnimalIdentity, OrganizationAnimalRecord)
- **Spec:** [spec.md — US-03](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - status `deceased` sa datumom i uzrokom (opcionalno);
  - zapis ostaje dostupan za medicinsku istoriju, ali se isključi iz aktivnih lista;
  - vlasnik dobija opciju arhive/exporta.
- **Verify:** `docker compose exec app php artisan test --filter=DeceasedAnimalTest`
- **Status:** [ ]

---

## T3 — Vrste i rase

### T301 — Species: definicija, kategorija, vitalni rasponi, vakcinacijski protokoli

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T004
- **Fajlovi:** `app/Domain/ClientPatient/*` (Species), `app/Filament/Platform/Resources/*`, `database/seeders/SpeciesSeeder.php`
- **Spec:** [spec.md — US-04](spec.md), [FR-023](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - najmanje 8 vrsta: CANINE, FELINE, EQUINE, BOVINE, OVINE, CAPRINE, AVIAN, REPTILE, SMALL_MAMMAL, EXOTIC;
  - svaka vrsta ima `default_vital_ranges` (težina, temperatura, HR, RR, BCS skala);
  - `vaccination_protocols` JSONB sa standardnim protokolima (core/non-core, intervali);
  - `category`: companion, equine, livestock, exotic, wildlife.
- **Verify:** `docker compose exec app php artisan test --filter=SpeciesVitalRangesTest`
- **Status:** [ ]

### T302 — Breeds: rasa po vrsti, veličinska kategorija, česte bolesti

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T301
- **Fajlovi:** `app/Domain/ClientPatient/*` (Breed), `app/Filament/Platform/Resources/*`, `database/seeders/BreedSeeder.php`
- **Spec:** [spec.md — US-04](spec.md), [FR-023](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - rasa pripada vrsti (FK);
  - `size_category` za pse (toy/small/medium/large/giant), konje (pony/horse/draft), itd.;
  - `common_conditions` JSONB za rasu (opcionalno);
  - seed sa najčešćim rasama za psa, mačke, konje.
- **Verify:** `docker compose exec app php artisan test --filter=BreedSpeciesRelationTest`
- **Status:** [ ]

### T303 — Validacija vitalnih parametara po vrsti

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T301, T402 (SOAP notes)
- **Fajlovi:** `app/Domain/Clinical/*` (VitalSignsValidator), `app/Domain/ClientPatient/*`
- **Spec:** [spec.md — US-04, US-06](spec.md), [FR-023](spec.md)
- **Model:** jak
- **Acceptance:**
  - unos temperature 42°C za mačku baca validacijsku grešku (normalno 38-39.2);
  - unos težine 400kg za mačku baca grešku;
  - BCS skala validira se po vrsti (1-9 za pse/mačke, 1-5 za konje/ostale);
  - validacija radi u SOAP bilješkama, anesteziji, hospitalizaciji.
- **Verify:** `docker compose exec app php artisan test --filter=VitalSignsValidationTest`
- **Status:** [ ]

### T304 — Vakcinacijski protokoli po vrsti (engine)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T301, T501 (vaccinations)
- **Fajlovi:** `app/Domain/Preventive/*` (VaccinationProtocolEngine)
- **Spec:** [spec.md — US-05](spec.md), [FR-024](spec.md)
- **Model:** jak
- **Acceptance:**
  - engine prima `species_id`, `age`, `vaccination_history` i vraća `next_due` za svaku core/non-core vakcinu;
  - podržava razne protokole (WSAVA, AAHA, regionalni);
  - automatski izračun `next_due_date` pri unosu vakcine.
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationProtocolEngineTest`
- **Status:** [ ]

---

## T4 — Klinički zapis

### T401 — Encounter: tipovi posjete, prostorija, status

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201, T101 (rooms)
- **Fajlovi:** `app/Domain/Clinical/*` (Encounter), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-06](spec.md), [FR-004](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `encounter_type`: consultation, vaccination, surgery, emergency, hospitalization, recheck, telemedicine, euthanasia;
  - `room_id` (FK na rooms);
  - `species_id` denormalizirano;
  - status: draft, signed, corrected, entered_in_error.
- **Verify:** `docker compose exec app php artisan test --filter=EncounterTypeTest`
- **Status:** [ ]

### T402 — SOAP bilješke sa šablonima i verzionisanjem

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T401
- **Fajlovi:** `app/Domain/Clinical/*` (ClinicalNote, SoapTemplate), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-06](spec.md), [FR-004](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - struktura: subjective, objective, assessment, plan (šifrovano) + vital_signs JSONB;
  - šabloni: wellness, vaccination, surgery, emergency, hospitalization, recheck, custom;
  - potpisana bilješka = nepromjenjiva; korekcija = nova verzija sa `supersedes_id`;
  - `note_template` polje za filtriranje.
- **Verify:** `docker compose exec app php artisan test --filter=SoapNoteVersioningTest`
- **Status:** [ ]

### T403 — Anestezijski protokol (ASA, monitoring, protokoli)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T401
- **Fajlovi:** `app/Domain/Clinical/*` (AnesthesiaRecord), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-07](spec.md), [FR-004](spec.md)
- **Model:** jak
- **Acceptance:**
  - ASA status I-V + E (emergency);
  - strukturirani JSONB: premedication, induction, maintenance, analgesia, fluid_therapy, monitoring;
  - monitoring intervali (EKG, SpO2, ETCO2, BP, temp);
  - potpisan, verzionisan (`supersedes_id`), nepromjenjiv.
- **Verify:** `docker compose exec app php artisan test --filter=AnesthesiaRecordTest`
- **Status:** [ ]

### T404 — Kirurški zapis (procedura, tehnička, komplikacije)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T401, T403 (anestezija)
- **Fajlovi:** `app/Domain/Clinical/*` (SurgeryRecord), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-07](spec.md), [FR-004](spec.md)
- **Model:** jak
- **Acceptance:**
  - procedura, tehnička, kirurg, asistent, anesteziolog;
  - komplikacije, zavoj, drenaža, antibiotik profilaksa, postop plan;
  - potpisan, verzionisan, nepromjenjiv.
- **Verify:** `docker compose exec app php artisan test --filter=SurgeryRecordTest`
- **Status:** [ ]

### T405 — Alergije, lijekovi, dijagnoze, opažanja (clinical)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201, T401
- **Fajlovi:** `app/Domain/Clinical/*` (Allergy, Medication, Condition, Observation)
- **Spec:** [spec.md — US-03](spec.md), [FR-004](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - alergije sa `criticality` (high = vidljivo na vrhu kartona);
  - lijekovi sa doziranjem, statusom, `supersedes_id` za promjene;
  - dijagnoze sa `clinical_status` (active/resolved/remission);
  - opažanja (vitalni parametri, lab rezultati) sa vrijednostima i jedinicama.
- **Verify:** `docker compose exec app php artisan test --filter=ClinicalRecordsTest`
- **Status:** [ ]

### T406 — Plan terapije i procedure (referenciranje na zub/regiju)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T402, T405
- **Fajlovi:** `app/Domain/Clinical/*` (TreatmentPlan, Procedure)
- **Spec:** [spec.md — US-04](spec.md), [FR-004](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - plan terapije: proposed/accepted/in_progress/completed/cancelled + verzionisanje;
  - procedura referencira: encounter, treatment_plan, ili regiju (payload JSONB);
  - status procedure: planned/in_progress/completed/cancelled.
- **Verify:** `docker compose exec app php artisan test --filter=TreatmentPlanProcedureTest`
- **Status:** [ ]

### T407 — Dokument upload, antivirus, signed download (isti kao dental)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201
- **Fajlovi:** `app/Domain/Documents/*` (Document, DocumentLink), integracija sa `clamav`
- **Spec:** [spec.md — US-05](spec.md), [plan.md — Dokumenti](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - dozvoljeni tip, veličina, sha256 validiraju se prije uploada;
  - upload direktno u object storage kroz signed URL;
  - `malware_status = clean` prije dijeljenja.
- **Verify:** `docker compose exec app php artisan test --filter=DocumentUploadTest`
- **Status:** [ ]

### T408 — DICOM dokumenti (priprema za P4)

- **Prioritet:** P2
- **Faza:** P4
- **Zavisi od:** T407
- **Fajlovi:** `app/Domain/Documents/*` (DicomDocument), `app/Http/Controllers/*`
- **Spec:** [plan.md — P4](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - DICOM se čuva kao dokument sa metadata u bazi;
  - Orthanc gateway za P4 (zadatak za budućnost).
- **Verify:** `ručni pregled: DICOM upload radi, metadata se čuvaju`
- **Status:** [ ]

### T409 — Laboratory integracije (orders, results, reference ranges)

- **Prioritet:** P1
- **Faza:** P3
- **Zavisi od:** T405 (Observation), T407
- **Fajlovi:** `app/Domain/Clinical/*` (LabOrder, LabResult), `app/Http/Controllers/Webhooks/*`
- **Spec:** [plan.md — P3](plan.md), [FR-012](spec.md)
- **Model:** jak
- **Acceptance:**
  - lab nalog: encouter, testovi, prioritet, uzorak;
  - rezultat: reference ranges po vrsti, flag (H/L/critical), PDF/JSON import;
  - webhook za IDEX, Antech, lokalne labore.
- **Verify:** `docker compose exec app php artisan test --filter=LabIntegrationTest`
- **Status:** [ ]

### T410 — Referral management (slanje/primanje referala)

- **Prioritet:** P2
- **Faza:** P4
- **Zavisi od:** T401, T405, T1107 (cross-practice consent)
- **Fajlovi:** `app/Domain/Clinical/*` (Referral), `app/Filament/Practice/Resources/*`
- **Spec:** [plan.md — P4](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - odaziv na referal: prihvati/odbij, termin, preneseni podaci uz consent;
  - povratni referal: izveštaj, preporuke.
- **Verify:** `docker compose exec app php artisan test --filter=ReferralTest`
- **Status:** [ ]

---

## T5 — Preventivna medicina

### T501 — Vakcinacije: batch, protokol, certifikat, podsjetnici

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T201, T301, T304
- **Fajlovi:** `app/Domain/Preventive/*` (Vaccination), `app/Filament/Practice/Resources/*`, `app/Console/Commands/*` (reminders)
- **Spec:** [spec.md — US-05](spec.md), [FR-024](spec.md)
- **Model:** jak
- **Acceptance:**
  - sve obavezna polja: vaccine_name, manufacturer, batch, expiry, route, site, next_due_date;
  - digitalni certifikat (PDF/QR) generisan pri unosu;
  - automatski podsjetnici (email/SMS/WhatsApp) 7/3/1 dan prije roka;
  - batch recall: upit koji vraća sve životinje primljene sa datim batchem.
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationBatchRecallTest`
- **Status:** [ ]

### T502 — Deworming i protuparazitski prepati

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T201, T501
- **Fajlovi:** `app/Domain/Preventive/*` (Deworming, PreventiveTreatment)
- **Spec:** [spec.md — US-05](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - slična struktura kao vakcinacije: product, active_ingredient, dose, frequency, next_due;
  - podsjetnici za redovne tretmane.
- **Verify:** `docker compose exec app php artisan test --filter=DewormingScheduleTest`
- **Status:** [ ]

### T503 — Vakcinalni certifikat: PDF generisanje, QR verifikacija

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T501
- **Fajlovi:** `app/Domain/Preventive/*` (VaccinationCertificate), `app/Http/Controllers/Public/*`
- **Spec:** [spec.md — US-05](spec.md), [FR-024](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - PDF sa: životinja, vlasnik, vakcine (datum, batch, rok), veterinarian potpis, QR kod;
  - javni endpoint `/public/certificates/{token}` za verifikaciju (bez prijave);
  - token ističe, jednokratan.
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationCertificateTest`
- **Status:** [ ]

### T504 — Batch tracking i recall management

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T501
- **Fajlovi:** `app/Domain/Preventive/*` (VaccinationBatch), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-05](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - evidencija batch-eva: vaccine_name, manufacturer, batch, expiry, received_date, quantity;
  - recall status: `normal`, `recalled`, `quarantined`;
  - upit: sve životinje sa datim batchem (za kontaktiranje vlasnika).
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationBatchTest`
- **Status:** [ ]

### T505 — Preventivni planovi (wellness plans)

- **Prioritet:** P2
- **Faza:** P3
- **Zavisi od:** T501, T502, T803 (subscriptions)
- **Fajlovi:** `app/Domain/Preventive/*` (WellnessPlan), `app/Domain/Commercial/*`
- **Spec:** [plan.md — P3](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - paket: godišnje pregledi, core vakcine, deworming, lab screening, dental;
  - mesečna/rate plaćanja, automatsko zakazivanje termina;
  - praćenje iskorištenosti usluga u planu.
- **Verify:** `docker compose exec app php artisan test --filter=WellnessPlanTest`
- **Status:** [ ]

---

## T6 — Scheduling

### T601 — Service catalog: tipovi usluga, trajanje, resursi

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101 (rooms), T102 (providers)
- **Fajlovi:** `app/Domain/Scheduling/*` (Service), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-09](spec.md), [FR-006](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `service_type`: consultation, vaccination, surgery, hospitalization, emergency, imaging, dental, lab, telemedicine, euthanasia;
  - `duration_min`, `buffer_before`, `buffer_after`;
  - `booking_mode`: direct, indirect, staff_only, emergency, surgery, hospitalization;
  - `required_resources`: JSONB (npr. `{"room_type": "surgery", "provider_role": "surgeon", "anesthesiologist": true}`);
  - `emergency_reserve_slots_per_day` za hitne usluge.
- **Verify:** `docker compose exec app php artisan test --filter=PracticeServiceCatalogResourceTest`
- **Status:** [ ]

### T602 — Availability engine (prostorije, veterinari, oprema, keneli)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T103, T104, T601, T701 (hospitalization kennels)
- **Fajlovi:** `app/Domain/Availability/*` (AvailabilityEngine), `app/Domain/Scheduling/*`
- **Spec:** [plan.md — Booking algoritam](plan.md), [FR-005](spec.md), [FR-018](spec.md)
- **Model:** jak
- **Acceptance:**
  - dostupnost = presjek engagement_schedules ∩ location_opening_hours minus closures/absences/appointments/hospitalization/buffers;
  - property-based test pokriva DST prelaz, interval preko ponoći, surgery sa anesteziologom;
  - surgery/hospitalization booking rezervišu prostoriju I tim.
- **Verify:** `docker compose exec app php artisan test --filter=IntervalPropertyTest`
- **Status:** [ ]

### T603 — Resource reservations i exclusion constraints

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T602
- **Fajlovi:** `app/Domain/Scheduling/*` (AppointmentResource, ProviderBusyInterval)
- **Spec:** [spec.md — US-09](spec.md), [../../memory/constitution.md](../../memory/constitution.md)
- **Model:** jak
- **Acceptance:**
  - nema dvostrukog bookinga obaveznog resursa — `EXCLUDE USING gist` na `appointment_resources`/`provider_busy_intervals`;
  - sistem ne potvrđuje termin ako prostorija, veterinarian, anesteziolog ili oprema nisu dostupni.
- **Verify:** `docker compose exec app php artisan test --filter=BookingConcurrencyTest`
- **Status:** [ ]

### T604 — Indirect booking confirmation workflow

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T603
- **Fajlovi:** `app/Domain/Scheduling/*` (BookingRequest)
- **Spec:** [spec.md — US-09](spec.md), [contracts/openapi.yaml — /booking-requests](contracts/openapi.yaml)
- **Model:** jak
- **Acceptance:**
  - `INDIRECT` booking zahtjev čeka eksplicitnu potvrdu ordinacije;
  - odbijeni/istekli zahtjev ne rezerviše resurse.
- **Verify:** `docker compose exec app php artisan test --filter=IndirectBookingServiceTest`
- **Status:** [ ]

### T605 — Surgery/Hospitalization booking (multi-resource)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T602, T603, T701
- **Fajlovi:** `app/Domain/Scheduling/*` (SurgeryBookingService, HospitalizationBookingService)
- **Spec:** [spec.md — US-09](spec.md), [FR-006](spec.md)
- **Model:** jak
- **Acceptance:**
  - surgery booking: rezerviše surgeon + anesthesiologist + surgery room + equipment (anesthesia machine, monitor);
  - hospitalization booking: rezerviše vet + tech + hospitalization room/kennel + monitoring equipment;
  - conflict detection ako je anesteziolog zakažan na drugoj operaciji.
- **Verify:** `docker compose exec app php artisan test --filter=SurgeryHospitalizationBookingTest`
- **Status:** [ ]

### T606 — Recurring appointments (kemoterapija, hemoterapija, kontrolne)

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T604
- **Fajlovi:** `app/Domain/Scheduling/*` (RecurringAppointment)
- **Spec:** [spec.md — Edge cases](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - serija termina: frekvencija (dnevno, nedeljno, mjesečno), broj ponavljanja ili krajnji datum;
  - izmjena serije: samo budući termini, prošli ostaju netaknuti;
  - otkazivanje serije sa opcijom "samo ovaj" / "svi budući".
- **Verify:** `docker compose exec app php artisan test --filter=RecurringAppointmentTest`
- **Status:** [ ]

### T607 — Waitlist za zauzete termine

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T604
- **Fajlovi:** `app/Domain/Scheduling/*` (Waitlist)
- **Spec:** [spec.md — US-09](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - vlasnik se dodaje na waitlist za određenu uslugu/veterinara/datum;
  - kad se slot oslobodi, automatska notifikacija (prvi na listi ima prioritet);
  - waitlist istekne nakon konfigurabilog vremena.
- **Verify:** `docker compose exec app php artisan test --filter=WaitlistTest`
- **Status:** [ ]

---

## T7 — Hospitalizacija

### T701 — Kennel board: prostorije, keneli, zauzeće

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101 (rooms tipa hospitalization)
- **Fajlovi:** `app/Domain/Hospitalization/*` (Kennel, KennelOccupancy), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-08](spec.md), [FR-004](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - hospitalization room ima kapacitet (broj kenela);
  - kennel board prikazuje: kenel, životinja, stanje, zaduženi vet/tech, admission/discharge datum;
  - zauzeće kenela blokira dostupnost za nove hospitalizacije.
- **Verify:** `docker compose exec app php artisan test --filter=KennelBoardTest`
- **Status:** [ ]

### T702 — Progress notes: vitalni parametri, lijekovi, fluidoterapija, alerti

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T701, T405 (Medication)
- **Fajlovi:** `app/Domain/Hospitalization/*` (HospitalizationProgressNote), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-08](spec.md)
- **Model:** jak
- **Acceptance:**
  - vitalni parametri na intervalima (konfigurabilno 1-6h): temp, HR, RR, SpO2, BP, urine output, appetite, water, BCS, pain score;
  - lijekovi: doziranje po kg, CRI kalkulacija, pump rate, kompatibilnost;
  - fluidoterapija: tip, brzina, volumen, aditivi, elektroliti;
  - alerti: trendovi (pad temperature <37, hipotenzija, anurija >6h), due lijekovi;
  - potpisane, verzionisane.
- **Verify:** `docker compose exec app php artisan test --filter=HospitalizationProgressTest`
- **Status:** [ ]

### T703 — Lijekovi u hospitalizaciji: doziranje po kg, CRI, kompatibilnost

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T405, T702, T801 (inventory)
- **Fajlovi:** `app/Domain/Hospitalization/*` (HospitalizationMedication), `app/Domain/Inventory/*`
- **Spec:** [spec.md — US-08](spec.md), [FR-025](spec.md)
- **Model:** jak
- **Acceptance:**
  - automatski izračun doze na osnovu `weight_kg` životinje;
  - CRI: mg/kg/h → ml/h kalkulacija za pumpu;
  - kompatibilnost lijekova u istom CRI (baza poznatih nekompatibilnosti);
  - evidencija primljenih doza sa vremenom i zaduženim tehnicarom.
- **Verify:** `docker compose exec app php artisan test --filter=HospitalizationMedicationCriTest`
- **Status:** [ ]

### T704 — Fluidoterapija: tip, brzina, aditivi, kontrola

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T702, T703
- **Fajlovi:** `app/Domain/Hospitalization/*` (FluidTherapy)
- **Spec:** [spec.md — US-08](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - tipovi: crystalloid, colloid, blood products, TPN;
  - brzina (ml/kg/h), ukupni volumen, aditivi (KCl, Mg, vit, insulin);
  - kontrola elektrolita: trend natrijum/kalijum, kalkulacija korekcije;
  - intake/output bilans.
- **Verify:** `docker compose exec app php artisan test --filter=FluidTherapyTest`
- **Status:** [ ]

### T705 — Discharge summary i preporuke

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T701, T702
- **Fajlovi:** `app/Domain/Hospitalization/*` (HospitalizationRecord), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-08](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - discharge summary: zadnja bilješka, dijagnoza, lijekovi za kući, preporuke, kontrolni termin;
  - digitalni prikaz za vlasnika (portal) + PDF;
  - automatsko zakazivanje kontrolnog termina ako je u planu.
- **Verify:** `docker compose exec app php artisan test --filter=DischargeSummaryTest`
- **Status:** [ ]

### T706 — Isolation室 management (zarazne bolesti)

- **Prioritet:** P1
- **Faza:** P1
- **Zavisi od:** T101 (rooms tipa isolation), T701
- **Fajlovi:** `app/Domain/Hospitalization/*` (IsolationProtocol), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-08](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - isolation room: poseban protokol ulaska/izlaza, PPE checklista;
  - životinja u isolation ne pojavljuje se na opštem kennel boardu;
  - poseban tim, poseban inventar, dezinfekcija posle discharge.
- **Verify:** `docker compose exec app php artisan test --filter=IsolationProtocolTest`
- **Status:** [ ]

---

## T8 — Inventar

### T801 — Inventory items: lijekovi, vakcine, potrošni materijal, kontrolisane supstance

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101
- **Fajlovi:** `app/Domain/Inventory/*` (InventoryItem), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — FR-025](spec.md), [research.md](research.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `item_type`: medication, vaccine, consumable, controlled_substance, diet, other;
  - `active_ingredient`, `concentration`, `unit` (vial, tablet, ml, mg);
  - `batch_tracking` boolean, `requires_prescription`, `controlled_substance_schedule`;
  - `min_stock`, `max_stock`, `supplier_id`, `cost_per_unit`, `selling_price`.
- **Verify:** `docker compose exec app php artisan test --filter=InventoryItemTest`
- **Status:** [ ]

### T802 — Inventory movements: prijem, izdavanje, primjena, otpis, transfer

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T801
- **Fajlovi:** `app/Domain/Inventory/*` (InventoryMovement), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — FR-025](spec.md), [research.md](research.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `movement_type`: receipt, dispense, administration, waste, adjustment, transfer, return;
  - `batch_number`, `expiry_date` (ako batch_tracking);
  - `reference_type` + `reference_id` (appointment, encounter, purchase_order, manual);
  - trigger odbija UPDATE/DELETE — samo append.
- **Verify:** `docker compose exec app php artisan test --filter=InventoryMovementTest`
- **Status:** [ ]

### T803 — Doziranje po kg i batch alerti

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T801, T405, T703
- **Fajlovi:** `app/Domain/Inventory/*` (DosageCalculator), `app/Domain/Clinical/*`
- **Spec:** [spec.md — FR-025](spec.md), [research.md](research.md)
- **Model:** jak
- **Acceptance:**
  - unos težine životinje → automatski izračun doze (mg/kg → ml/tablete);
  - alerti: rok trajanja <30 dana, stanje < min_stock, batch recall;
  - kontrolisane supstance: poseban log, dvostruka potvrda za izdavanje.
- **Verify:** `docker compose exec app php artisan test --filter=DosageCalculatorTest`
- **Status:** [ ]

### T804 — Nabavka i dobavljači (purchase orders)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T801, T802
- **Fajlovi:** `app/Domain/Inventory/*` (Supplier, PurchaseOrder), `app/Filament/Practice/Resources/*`
- **Spec:** [plan.md — P2](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - dobavljači: naziv, kontakt, katalog, cijene, vremenska roka isporuke;
  - purchase order: stavke, količine, očekivani datum, status;
  - primka: ažurira stanje, batch, expiry, cijenu.
- **Verify:** `docker compose exec app php artisan test --filter=PurchaseOrderTest`
- **Status:** [ ]

---

## T9 — Pacijentski portal i consent

### T901 — Vlasnički nalog: registracija, OTP login, poveza sa životinjama

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T201, T205
- **Fajlovi:** `app/Http/Controllers/Portal/*`, `app/Domain/Consent/*`, `mobile/lib/screens/portal_screen.dart`
- **Spec:** [spec.md — US-11](spec.md), [FR-009](spec.md)
- **Model:** jak
- **Acceptance:**
  - registracija vlasnika: email/telefon, OTP verifikacija;
  - poveza sa životinjama: poziv od ordinacije (token) ili samo pretraga po mikročipu/imenu;
  - vidi sve svoje životinje, termini, vakcinacije, lijekove.
- **Verify:** `docker compose exec app php artisan test --filter=OwnerPortalRegistrationTest`
- **Status:** [ ]

### T902 — Portal: moji termini, životinje, vakcinacije, lijekovi

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T901
- **Fajlovi:** `app/Http/Controllers/Portal/*`, `mobile/lib/screens/*`
- **Spec:** [spec.md — US-11](spec.md), [FR-009](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - nadolazeći/prošli termini sa akcijama (otkaz, ICS kalendar);
  - životinje: profil, zdravstvena kartica, težina trend, BCS;
  - vakcinacije: lista sa rokovi, digitalni certifikat (PDF download);
  - lijekovi: aktivni, refill zahtjevi, podsjetnici.
- **Verify:** `docker compose exec app php artisan test --filter=OwnerPortalDashboardTest`
- **Status:** [ ]

### T903 — Online booking vlasnika (javni profil + portal)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T604, T901, T1001 (public profiles)
- **Fajlovi:** `app/Http/Controllers/Public/*`, `app/Http/Controllers/Portal/*`, `mobile/lib/screens/*`
- **Spec:** [spec.md — US-12](spec.md), [FR-006](spec.md)
- **Model:** jak
- **Acceptance:**
  - javni profil: usluga → datum → slot → OTP login → potvrda;
  - portal: isti tok, ali već prijavljen;
  - `direct` = confirmed, `indirect` = requested (čeka recepciju);
  - hitni kontakt iznad booking forme (ustav §1, §6).
- **Verify:** `docker compose exec app php artisan test --filter=OwnerOnlineBookingTest`
- **Status:** [ ]

### T904 — Consent grant/revoke (granularno, vremenski ograničeno)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T201, T901
- **Fajlovi:** `app/Domain/Consent/*` (ConsentGrant), `app/Http/Controllers/Portal/*`, `app/Http/Controllers/Public/*`
- **Spec:** [spec.md — US-11](spec.md), [FR-010](spec.md)
- **Model:** jak
- **Acceptance:**
  - vlasnik bira: šta (klinički zapis, vakcinacije, lijekovi, lab), kome (ordinacija), do kada;
  - opoziv u bilo kom trenutku;
  - ordinacija ne vidi bez važećeg grant-a.
- **Verify:** `docker compose exec app php artisan test --filter=ConsentGrantRevokeTest`
- **Status:** [ ]

### T905 — Export podataka (GDPR, vlasnički portal)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T904
- **Fajlovi:** `app/Domain/Consent/*` (PatientExportService), `app/Http/Controllers/Portal/*`
- **Spec:** [spec.md — FR-010](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - export: JSON (struktura) + PDF (čitljiv) + dokumenti;
  - audit log upisuje `patient_export` sa scope-om.
- **Verify:** `docker compose exec app php artisan test --filter=PatientExportTest`
- **Status:** [ ]

### T906 — Starateljstvo (guardianship) u portalu

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T206, T901
- **Fajlovi:** `app/Domain/ClientPatient/*`, `app/Http/Controllers/Portal/*`
- **Spec:** [spec.md — US-03](spec.md), [FR-009](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - staratelj vidi životinje za koje ima starateljstvo (valid_range);
  - istekao valid_range → automatski gubi pristup.
- **Verify:** `docker compose exec app php artisan test --filter=GuardianshipPortalTest`
- **Status:** [ ]

---

## T10 — Marketplace i direktorijum

### T1001 — Javni profil ordinacije: usluge, vrste, cijene, tim, slike

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T101, T106, T109
- **Fajlovi:** `app/Domain/Marketplace/*` (PublicProfile), `app/Filament/Practice/Resources/*`, `app/Http/Controllers/Public/*`
- **Spec:** [spec.md — US-12](spec.md), [FR-017](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - usluge sa cijenama (fiksna/od-do/procjena);
  - vrste životinja koje ordinacija tretira (`location_species`);
  - tim: veterinari sa javnim profilima, tehničari;
  - slike: logo, naslovna, galerija, prostorije.
- **Verify:** `docker compose exec app php artisan test --filter=PublicProfileTest`
- **Status:** [ ]

### T1002 — Recenzije: samo vlasnici sa završenim posjetom

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1001, T901
- **Fajlovi:** `app/Domain/Marketplace/*` (Review), `app/Http/Controllers/Public/*`
- **Spec:** [spec.md — US-12](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - recenziju može ostaviti samo vlasnik sa `completed` appointmentom;
  - ocjena 1-5 + tekst (moderacija);
  - veterinarian/ordinacija ne može obrisati, samo prijaviti.
- **Verify:** `docker compose exec app php artisan test --filter=ReviewTest`
- **Status:** [ ]

### T1003 — Geo pretraga: vrsta životinje, usluga, grad, radno vrijeme

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1001, T1301 (location_species)
- **Fajlovi:** `app/Http/Controllers/Public/*`, `app/Domain/Directory/*`
- **Spec:** [spec.md — US-13](spec.md), [plan.md — Geo pretraga](plan.md)
- **Model:** jak
- **Acceptance:**
  - filtriranje po: vrsti životinje (species), usluzi, gradu/radijusu, jeziku, radnom vremenu;
  - "otvoreno sada" u timezone-u lokacije;
  - koordinate vlasnika tranzijentne, nikad ne persistuju.
- **Verify:** `docker compose exec app php artisan test --filter=GeoSearchSpeciesTest`
- **Status:** [ ]

### T1004 — Sponzorisani rezultati i ranking

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1003
- **Fajlovi:** `app/Domain/Marketplace/*` (SponsoredCampaign), `app/Http/Controllers/Public/*`
- **Spec:** [spec.md — US-12](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - sponzorisani rezultati označeni;
  - ranking ne koristi zdravstvene podatke;
  - kampanja: budget, trajanje, cilj (grad, vrsta, usluga).
- **Verify:** `docker compose exec app php artisan test --filter=SponsoredCampaignTest`
- **Status:** [ ]

### T1005 — Javni API za direktorijum (/public/practices, /public/slots)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1003, T601
- **Fajlovi:** `app/Http/Controllers/Public/*`, `contracts/openapi.yaml`
- **Spec:** [spec.md — US-12, US-13](spec.md), [contracts/openapi.yaml](contracts/openapi.yaml)
- **Model:** jak
- **Acceptance:**
  - `GET /public/practices` — filtri: city, lat/lng, species, service, language, open_now, emergency;
  - `GET /public/slots` — location_id, service_id, from, to (aggregirana sloboda);
  - rate limit, keš 60s, `Cache-Control: no-store` za medicinske odgovore.
- **Verify:** `docker compose exec app php artisan test --filter=PublicApiDirectoryTest`
- **Status:** [ ]

### T1006 — Location species (vrste koje lokacija tretira)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101, T301
- **Fajlovi:** `app/Domain/Tenancy/*` (LocationSpecies), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-13](spec.md), [FR-017](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - veza location ↔ species (M:N);
  - koristi se u geo pretrazi i javnom profilu;
  - ordinacija bira koje vrste tretira pri onboarding.
- **Verify:** `docker compose exec app php artisan test --filter=LocationSpeciesTest`
- **Status:** [ ]

---

## T11 — AI trijaža

### T1101 — Rules-first crvene zastavice (GDV, anafilaksija, disneja, urinarni zator, distocija)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T601 (emergency service)
- **Fajlovi:** `app/Domain/Triage/*` (TriageRules), `config/triage.php`
- **Spec:** [spec.md — US-10](spec.md), [research.md](research.md)
- **Model:** jak
- **Acceptance:**
  - pravila za: GDV (napuhnut stomak, neuspješna povraćanja), anafilaksija (otek, disneja), disneja (otvorene usta, cijanaza), urinarni zator (mačke - čežnja, bol), distocija (dugotrajan porod, plod u kanalu);
  - svako pravilo vraća: hitnost=emergency, poruka, telefon hitne službe.
- **Verify:** `docker compose exec app php artisan test --filter=TriageRedFlagsTest`
- **Status:** [ ]

### T1102 — LLM strukturisanje slobodnog teksta (simptomi, povijest)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1101
- **Fajlovi:** `app/Domain/Triage/*` (TriageLlmService), `config/triage.php`
- **Spec:** [spec.md — US-10](spec.md)
- **Model:** jak
- **Acceptance:**
  - unos: slobodan tekst vlasnika, vrsta, starost, spol, rasa;
  - izlaz JSON: kategorija, hitnost, raspon trajanja, specijalnost, obrazloženje, confidence;
  - PII minimizacija — model ne prima ime vlasnika, adresu, mikročip.
- **Verify:** `docker compose exec app php artisan test --filter=TriageLlmOutputTest`
- **Status:** [ ]

### T1103 — Human review queue (veterinarian/tehničar potvrđuje)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1102
- **Fajlovi:** `app/Domain/Triage/*` (TriageAssessment), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-10](spec.md)
- **Model:** jak
- **Acceptance:**
  - trijaža assessment: `pending`, `confirmed`, `corrected`, `dismissed`;
  - veterinarian vidi AI izlaz + pravila, može potvrditi/ispraviti/odbiti;
  - audit: `triage_assessment.reviewed` sa kontekstom `{ai_output, human_decision}`.
- **Verify:** `docker compose exec app php artisan test --filter=TriageReviewQueueTest`
- **Status:** [ ]

### T1104 — Model/prompt versioning i evaluation set

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T1102
- **Fajlovi:** `app/Domain/Triage/*` (TriageVersioning), `tests/Evaluation/*`
- **Spec:** [spec.md — US-10](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - čuvaju se: model, version, prompt_template_version, input_summary, output, human_correction;
  - evaluation set sa testnim slučajevima (crvene zastavice, uobičajeni simptomi);
  - metrije: sensitivity, specificity za crvene zastavice.
- **Verify:** `docker compose exec app php artisan test --filter=TriageEvaluationTest`
- **Status:** [ ]

### T1105 — Safety fallback bez AI-a (rules-only mode)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T1101
- **Fajlovi:** `app/Domain/Triage/*` (TriageFallback)
- **Spec:** [spec.md — US-10](spec.md)
- **Model:** jak
- **Acceptance:**
  - ako LLM ne radi (timeout, error, quota), sistem koristi SAMO rules-first crvene zastavice;
  - trijaža domen nema hard dependency na HTTP klijent za LLM;
  - test dokazuje da fallback radi bez mreže.
- **Verify:** `docker compose exec app php artisan test --filter=TriageFallbackTest`
- **Status:** [ ]

---

## T12 — Hitna pomoć

### T1201 — Emergency duty shifts (dežurni raspored 24/7)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T101, T102
- **Fajlovi:** `app/Domain/Emergency/*` (EmergencyDutyShift), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-14](spec.md), [plan.md — Dežurstvo](plan.md)
- **Model:** jak
- **Acceptance:**
  - smjena: lokacija, početak/kraj (tstzrange), tim (veterinari/tehničari), telefon;
  - `EXCLUDE USING gist` na lokaciji i vremenskom rasponu (nema preklapanja);
  - podržava smjenu preko ponoći;
  - `public_listed` boolean za javnu vidljivost.
- **Verify:** `docker compose exec app php artisan test --filter=EmergencyDutyShiftTest`
- **Status:** [ ]

### T1202 — Emergency routing (hitno rutiranje bez prijave)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T1201, T1101 (red flags)
- **Fajlovi:** `app/Domain/Emergency/*` (EmergencyRouter), `app/Http/Controllers/Public/*`
- **Spec:** [spec.md — US-14](spec.md), [plan.md — Hitno rutiranje](plan.md)
- **Model:** jak
- **Acceptance:**
  - `GET /public/emergency/nearby` — grad ili lat/lng → najbliža dežurna ordinacija;
  - NIKAD prazan odgovor: ako nema dežurne u radijusu → širi radijus → zadnje prikazuje 112/985/unique national emergency number;
  - crvena zastavica iz trijaže redirect na hitni endpoint;
  - log rutiranja bez identifikacionih podataka vlasnika.
- **Verify:** `docker compose exec app php artisan test --filter=EmergencyRoutingTest`
- **Status:** [ ]

### T1203 — Rezervisani hitni slotovi (emergency_reserve_slots_per_day)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T601, T1201
- **Fajlovi:** `app/Domain/Scheduling/*` (Service), `app/Domain/Availability/*`
- **Spec:** [spec.md — US-14](spec.md), [plan.md — Booking algoritam](plan.md)
- **Model:** jak
- **Acceptance:**
  - `services.emergency_reserve_slots_per_day` rezerviše N slotova/dan za hitne;
  - ovi slotovi NE vidljivi u javnom bookingu (`GET /public/slots`);
  - dostupni samo kroz hitno rutiranje ili staff booking.
- **Verify:** `docker compose exec app php artisan test --filter=EmergencyReserveSlotsTest`
- **Status:** [ ]

### T1204 — Hitni kontakt bez prijave (telefon prvak)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T1202
- **Fajlovi:** `app/Http/Controllers/Public/*`, `mobile/lib/screens/emergency_screen.dart`
- **Spec:** [spec.md — US-14](spec.md), [ustav.md §1, §6](../../memory/constitution.md)
- **Model:** jak
- **Acceptance:**
  - hitni telefon prikazan BEZ ikakvog booking koraka, bez prijave;
  - mobilna aplikacija: hitna pomoć tab uvijek vidljiv, crvena ikona;
  - web: hitni banner na svim javnim stranicama.
- **Verify:** `docker compose exec app php artisan test --filter=EmergencyContactNoAuthTest`
- **Status:** [ ]

### T1205 — Dežurna smjena preko ponoći i prelaz DST

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T1201
- **Fajlovi:** `app/Domain/Emergency/*`, `app/Domain/Availability/*`
- **Spec:** [spec.md — US-14](spec.md), [plan.md — Radno vrijeme](plan.md)
- **Model:** jak
- **Acceptance:**
  - smjena 22:00-06:00 se ispravno računa u dostupnosti;
  - DST prelaz (zadnji nedjelj u martu/oktobru) ne pokvari izračun "otvoreno sada";
  - property-based test za sve DST scenarije.
- **Verify:** `docker compose exec app php artisan test --filter=EmergencyDutyDstTest`
- **Status:** [ ]

### T1206 — Javni broj hitne pomoći kao zadnji fallback

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T1202
- **Fajlovi:** `app/Domain/Emergency/*`, `config/emergency.php`
- **Spec:** [spec.md — US-14](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - konfigurabilni nacionalni brojevi: BiH 124, RS 124, Srbija 1985, Crna Gora 112, Makedonija 194, Slovenija 112;
  - ako nijedna ordinacija ne odgovara → prikazuje nacionalni broj.
- **Verify:** `docker compose exec app php artisan test --filter=NationalEmergencyNumberTest`
- **Status:** [ ]

---

## T13 — Dostupnost, zatvaranja i odsustva

### T1301 — Location opening hours (radno vrijeme po danu, periodima)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101
- **Fajlovi:** `app/Domain/Availability/*` (LocationOpeningHours), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-15](spec.md), [plan.md — Radno vrijeme](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - intervali po danu sedmice (ponedjeljak=1...nedjelja=7);
  - period važenja (`valid_from`, `valid_until`);
  - više intervala po danu (jutro/podne);
  - timezone na lokaciji.
- **Verify:** `docker compose exec app php artisan test --filter=LocationOpeningHoursTest`
- **Status:** [ ]

### T1302 — Location closures (zatvaranja ordinacije)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T1301
- **Fajlovi:** `app/Domain/Availability/*` (LocationClosure), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-15](spec.md), [plan.md — Zatvaranja](plan.md)
- **Model:** jak
- **Acceptance:**
  - zatvaranje: lokacija ili cijela organizacija, period, razlog, `blocks_booking`;
  - kreiranje preko potvrđenih termina → lista pogođenih + reschedule workflow;
  - nikad tiho otkazivanje.
- **Verify:** `docker compose exec app php artisan test --filter=LocationClosureRescheduleTest`
- **Status:** [ ]

### T1303 — Provider absences (odsustva veterinara)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T102, T1301
- **Fajlovi:** `app/Domain/Availability/*` (ProviderAbsence), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-15](spec.md), [plan.md — Odsustva](plan.md)
- **Model:** jak
- **Acceptance:**
  - odsustvo: veterinarian, period, tip (godisnji, bolovanje, edukacija, ostalo), `visibility` (full/busy_mask_only);
  - `cross_practice_shared` sa saglasnošću veterinara;
  - javni profil ne vidi razlog.
- **Verify:** `docker compose exec app php artisan test --filter=ProviderAbsenceTest`
- **Status:** [ ]

### T1304 — Resource blocks (blokade prostorija/opreme)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101, T1301
- **Fajlovi:** `app/Domain/Availability/*` (ResourceBlock), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-15](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - blokada: room/equipment, period, razlog;
  - uklonjuje resurs iz dostupnosti.
- **Verify:** `docker compose exec app php artisan test --filter=ResourceBlockTest`
- **Status:** [ ]

### T1305 — Public holidays (praznici po državi/entitetu)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T101 (country_code na organizaciji/lokaciji)
- **Fajlovi:** `app/Domain/Availability/*` (PublicHoliday), `database/seeders/PublicHolidaySeeder.php`
- **Spec:** [spec.md — US-15](spec.md), [plan.md — Praznici](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - praznici: država, entitet (za BiH), datum, naziv, `is_national`;
  - seeder za BiH (FBiH/RS/BD), Srbija, Crna Gora, Makedonija, Slovenija;
  - automatski primjenjuju se na `location_opening_hours` (zatvaranje).
- **Verify:** `docker compose exec app php artisan test --filter=PublicHolidayTest`
- **Status:** [ ]

### T1306 — Reschedule workflow (pogođeni termini pri zatvaranju/odsustvu)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T1302, T1303, T604
- **Fajlovi:** `app/Domain/Scheduling/*` (RescheduleWorkflow), `app/Domain/Availability/*`
- **Spec:** [spec.md — US-15](spec.md), [plan.md — Zatvaranja](plan.md)
- **Model:** jak
- **Acceptance:**
  - event `AppointmentReschedulingRequested` sa listom pogođenih termina;
  - osoblje bira: pomeri na slobodan slot, otkaži, preda drugom vetu;
  - vlasnik dobija notifikaciju (email/SMS/WhatsApp).
- **Verify:** `docker compose exec app php artisan test --filter=RescheduleWorkflowTest`
- **Status:** [ ]

### T1307 — Cross-practice busy mask (uz saglasnost)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T104, T1303
- **Fajlovi:** `app/Domain/Availability/*` (CrossPracticeBusyMask)
- **Spec:** [spec.md — US-15, US-02](spec.md)
- **Model:** jak
- **Acceptance:**
  - ordinacija B vidi "zauzeto" za veterinara iz ordinacije A SAMO ako `cross_practice_shared=true`;
  - bez saglasnosti — nema nikakvog podatka;
  - vet vidi svoje cross-practice blokade u svom kalendaru.
- **Verify:** `docker compose exec app php artisan test --filter=CrossPracticeBusyMaskTest`
- **Status:** [ ]

---

## T14 — Jezici i lokalizacija

### T1401 — UI locale (7 jezika: bs, sr, sr-Cyrl, hr, sl, mk, en)

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T002
- **Fajlovi:** `lang/*/ui.php`, `lang/*/practice.php`, `lang/*/portal.php`, `mobile/lib/l10n/*`
- **Spec:** [spec.md — US-16](spec.md), [FR-011](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - svi 7 jezika za: javni web, practice panel, vlasnički portal, mobilna aplikacija;
  - test pariteta ključeva (isti skup u svim jezicima);
  - latinica i ćirilica za srpski.
- **Verify:** `docker compose exec app php artisan test --filter=UiLocaleParityTest`
- **Status:** [ ]

### T1402 — Provider languages (jezici usluge veterinara)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T106
- **Fajlovi:** `app/Domain/Identity/*` (ProviderLanguage), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-16](spec.md), [FR-021](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `proficiency`: native, fluent, professional, basic;
  - `verified` boolean sa dokazom;
  - `public` boolean za javnu vidljivost.
- **Verify:** `docker compose exec app php artisan test --filter=ProviderLanguageTest`
- **Status:** [ ]

### T1403 — Location languages (jezici usluge lokacije)

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T101
- **Fajlovi:** `app/Domain/Tenancy/*` (LocationLanguage), `app/Filament/Practice/Resources/*`
- **Spec:** [spec.md — US-16](spec.md), [FR-021](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - identično provider jezicima: proficiency, verified, public;
  - koristi se u direktorijumu za filtriranje.
- **Verify:** `docker compose exec app php artisan test --filter=LocationLanguageTest`
- **Status:** [ ]

### T1404 — Species/Breed names po jezicima

- **Prioritet:** P1
- **Faza:** P2
- **Zavisi od:** T301, T302
- **Fajlovi:** `app/Domain/ClientPatient/*` (Species, Breed), `database/seeders/*`
- **Spec:** [spec.md — US-04](spec.md), [FR-011](spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `name_jsonb` na species i breeds sa prevodima za 7 jezika;
  - fallback na engleski/latinski ako fali prijevod.
- **Verify:** `docker compose exec app php artisan test --filter=SpeciesBreedLocalizationTest`
- **Status:** [ ]

### T1405 — Klinicki zapis se ne prevodi automatski

- **Prioritet:** P0
- **Faza:** P2
- **Zavisi od:** T402, T1401
- **Fajlovi:** `app/Domain/Clinical/*`, `app/Http/Controllers/Portal/*`
- **Spec:** [spec.md — US-16](spec.md), [FR-021](spec.md)
- **Model:** jak
- **Acceptance:**
  - SOAP bilješke, anestezija, kirurgija ostaju na originalnom jeziku;
  - portal/vlasnik vidi original; opcionalno ručni prijevod od veterinara;
  - nikad automatski MT (machine translation) na klinički zapis.
- **Verify:** `docker compose exec app php artisan test --filter=ClinicalRecordNoAutoTranslateTest`
- **Status:** [ ]

---

## T15 — Produkcija

### T1501 — DPIA i threat model

- **Prioritet:** P0
- **Faza:** P0
- **Zavisi od:** T001
- **Fajlovi:** `docs/security/DPIA.md`, `docs/security/THREAT-MODEL.md`
- **Spec:** [plan.md — P0](plan.md)
- **Model:** jak
- **Acceptance:**
  - DPIA pokriva: klinički podaci životinja, vlasnički podaci, mikročip, cross-border transfer;
  - threat model: STRIDE analiza, mitigacije, residual risk.
- **Verify:** `ručni pregled: dokumenti postoje i su potpisani od DPO-a`
- **Status:** [ ]

### T1502 — Backup i restore drill (kvartalno)

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T001
- **Fajlovi:** `docs/operations/BACKUP-RESTORE.md`, `scripts/backup-restore-drill.sh`
- **Spec:** [plan.md — Deployment](plan.md)
- **Model:** jak
- **Acceptance:**
  - PITR konfigurisan na managed PostgreSQL;
  - restore drill testiran na staging-u (pełni restore + verifikacija tenant izolacije);
  - RPO 15 min, RTO 4h dokumentovano.
- **Verify:** `ručni pregled: drill log i verifikacija`
- **Status:** [ ]

### T1503 — MFA za osoblje, obavezno za privilegirane uloge

- **Prioritet:** P0
- **Faza:** P1
- **Zavisi od:** T004
- **Fajlovi:** `app/Http/Middleware/*`, `app/Models/User.php`, `config/fortify.php`
- **Spec:** [plan.md — Nefunkcionalni](plan.md)
- **Model:** jak
- **Acceptance:**
  - MFA (TOTP) za sve osoblje ordinacije;
  - obavezno za: owner_admin, finance, platform_admin;
  - backup codes, recovery flow.
- **Verify:** `docker compose exec app php artisan test --filter=MfaEnforcementTest`
- **Status:** [ ]

### T1504 — Fiskalizacija 4 jurisdikcije (FBiH, RS, Srbija, Makedonija)

- **Prioritet:** P1
- **Faza:** P3
- **Zavisi od:** T803 (commercial)
- **Fajlovi:** `app/Domain/Billing/Fiscalization/*`, `config/fiscalization.php`
- **Spec:** [plan.md — P3](plan.md)
- **Model:** jak
- **Acceptance:**
  - `FiscalizationRouter` fail-closed po jurisdikciji (subdivision_code na organizaciji);
  - `FiscalPayload` allowlist — klinički podaci NIKAD ne idu u poreski sistem;
  - `markPaid()` u transakciji sa fiskalizacijom (nema plaćene-nefiskalizovane).
- **Verify:** `docker compose exec app php artisan test --filter=FiscalizationRouterTest`
- **Status:** [ ]

### T1505 — Lab/Pharmacy adapteri (IDEXX, Antech, lokalni, apoteke)

- **Prioritet:** P1
- **Faza:** P3
- **Zavisi od:** T409, T801
- **Fajlovi:** `app/Domain/Clinical/LabAdapters/*`, `app/Domain/Inventory/PharmacyAdapters/*`, `app/Http/Controllers/Webhooks/*`
- **Spec:** [plan.md — P3](plan.md), [FR-012](spec.md)
- **Model:** jak
- **Acceptance:**
  - adapter interfejs: `order`, `result`, `catalog`;
  - IDEX, Antech, lokalni lab webhook;
  - apoteka: recept, izdavanje, povrat, stanje.
- **Verify:** `docker compose exec app php artisan test --filter=LabPharmacyAdapterTest`
- **Status:** [ ]

### T1506 — Pilot migracija i onboarding runbook

- **Prioritet:** P1
- **Faza:** P3
- **Zavisi od:** T1501, T1502
- **Fajlovi:** `docs/operations/PILOT-MIGRATION.md`, `docs/operations/ONBOARDING.md`
- **Spec:** [plan.md — P3](plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - runbook: exports iz legacy sistema (Cornerstone, Avimark, ezyVet, lokalni), mapping polja, validacija, go-live checklist;
  - sintetički podaci za testiranje migracije.
- **Verify:** `ručni pregled: runbook pokriva end-to-end migraciju`
- **Status:** [ ]