# Data model

## Tri nivoa identiteta i podataka

1. `users` — login identitet.
2. `animal_identities` / `owners` / `providers` — globalni platformski identitet osobe/životinje.
3. `organization_animal_records` i kliničke tabele — podaci koje vodi konkretna ordinacija.

Vlasnik može postojati u više ordinacija bez automatskog dijeljenja kartona životinje. `consent_grants` omogućava kontrolisani cross-tenant prikaz izvornog zapisa.

---

## Glavni agregati

| Agregat | Entiteti |
|---|---|
| Tenancy | organizations, locations, memberships |
| Workforce | providers, provider_profiles, provider_licenses, education, certificates, engagements, specialties, schedules |
| Resources | rooms, equipment, resource_blocks |
| Client/Patient | owners, animal_identities, organization_animal_records, species, breeds |
| Clinical | encounters, clinical_notes (SOAP), anesthesia_records, surgery_records, hospitalization_records |
| Preventive | vaccinations, deworming, preventive_treatments |
| Scheduling | services, appointments, appointment_resources, triage_assessments |
| Sharing | practice_relationships, consent_grants, access_audit_logs |
| Content | documents, document_links |
| Commercial | price_items, invoices, payments, subscriptions |
| Marketplace | public_profiles, reviews, sponsored_campaigns |
| Directory | location_geo, location_opening_hours, public_profiles, location_languages, location_species |
| Emergency | emergency_duty_shifts, emergency_routing_logs |
| Availability | engagement_schedules, location_closures, provider_absences, resource_blocks |
| Inventory | inventory_items, inventory_movements |

---

## Vlasništvo

- `animal_identities`: platforma kao controller/ili joint-controller model treba pravno definisati.
- klinički zapis: ordinacija koja ga je kreirala.
- dokument: isti owner kao vezani klinički kontekst.
- vlasnikove deklaracije: vlasnik je izvor; ordinacija ih potvrđuje ili kopira u svoj klinički zapis.
- saglasnost: izdaje vlasnik, prima tačno određena ordinacija.
- radno vrijeme, zatvaranja i dežurstva su tenant-owned, ali javno objavljivi dio je eksplicitno publikovan;
- jezici veterinara su globalni podatak.

---

## Životinja (Patient) — ključne razlike od stomatologije

### animal_identities

- `species_id` (FK na `species`) — obavezan
- `breed_id` (FK na `breeds`, nullable) — rasa
- `sex` — `male`, `female`, `neutered_male`, `spayed_female`, `unknown`
- `date_of_birth_enc` / `age_estimate` — šifrovano / procjena
- `microchip_enc` — šifrovan mikročip
- `color_markings` — boja, oznake
- `reproductive_status` — `intact`, `neutered`, `spayed`, `pregnant`, `lactating`
- `weight_kg` — trenutna težina (ne šifrovana, za doziranje)
- `body_condition_score` — 1-9 (lažavi) ili 1-5 (obični)
- `alerts_summary` — JSONB: alergije, upozorenja, rizici

### organization_animal_records

- `local_record_number` — lokalni broj kartona
- `status` — `active`, `inactive`, `deceased`, `transferred`
- `owner_id` (FK na `owners`) — vlasnik u ovoj ordinaciji

### owners

- `user_id` (FK na `users`, nullable) — ako vlasnik ima nalog
- `legal_name_enc` — šifrovano ime
- `contact_enc` — šifrovano kontakt (telefon, email, adresa)
- `emergency_contact_enc` — hitni kontakt
- `preferred_language` — jezik komunikacije
- `communication_consent` — saglasnost za podsjetnike

---

## Vrste i rase (Species & Breeds)

### species

- `code` — kratki kod (npr. `CANINE`, `FELINE`, `EQUINE`, `BOVINE`, `AVIAN`, `REPTILE`, `SMALL_MAMMAL`, `EXOTIC`)
- `name_jsonb` — naziv po jezicima
- `category` — `companion`, `equine`, `livestock`, `exotic`, `wildlife`
- `default_vital_ranges` — JSONB sa referentnim rasponima:
  - `weight_kg`: {min, max, unit}
  - `temperature_c`: {min, max}
  - `heart_rate_bpm`: {min, max}
  - `respiratory_rate_bpm`: {min, max}
  - `bcs_scale` — `1-9` ili `1-5`
- `vaccination_protocols` — JSONB: standardni protokoli po vrsti

### breeds

- `species_id` (FK)
- `name` — naziv rase
- `name_ascii` — za pretragu
- `size_category` — `toy`, `small`, `medium`, `large`, `giant` (za pse), itd.
- `common_conditions` — JSONB: česte bolesti rase (opcionalno)
- `notes` — napomene

---

## Klinički zapis

### encounters

- `encounter_type` — `consultation`, `vaccination`, `surgery`, `emergency`, `hospitalization`, `recheck`, `telemedicine`, `euthanasia`
- `species_id` (denormalizirano za brze upite)
- `room_id` (FK na `rooms`)
- `started_at`, `ended_at`
- `status` — `draft`, `signed`, `corrected`, `entered_in_error`

### clinical_notes (SOAP)

- `subjective_enc` — šifrovano
- `objective_enc` — šifrovano (vitalni parametri ovdje ili zasebno)
- `assessment_enc` — šifrovano
- `plan_enc` — šifrovano
- `vital_signs` — JSONB: weight, temp, HR, RR, CRT, BCS, pain_score, mucus_membrane, capillary_refill
- `note_template` — `wellness`, `vaccination`, `surgery`, `emergency`, `hospitalization`, `recheck`, `custom`
- `record_status` — `draft`, `signed`, `corrected`, `entered_in_error`
- `supersedes_id` — za korekcije

### anesthesia_records

- `encounter_id` (FK)
- `asa_status` — `I`, `II`, `III`, `IV`, `V`, `E` (emergency)
- `premedication` — JSONB
- `induction` — JSONB
- `maintenance` — JSONB
- `analgesia` — JSONB
- `fluid_therapy` — JSONB
- `monitoring` — JSONB (EKG, SpO2, ETCO2, BP, temp, intervals)
- `complications` — text
- `recovery_notes` — text
- `record_status` — `draft`, `signed`, `corrected`, `entered_in_error`
- `supersedes_id`

### surgery_records

- `encounter_id` (FK)
- `procedure_text` — opis procedure
- `procedure_codes` — JSONB (npr. VSN/VECTRA kodovi)
- `technique` — text
- `surgeon_id` (FK na `providers`)
- `assistant_ids` — UUID[]
- `anesthesiologist_id` (FK na `providers`, nullable)
- `complications` — text
- `suture_material` — text
- `drain_placement` — boolean + details
- `antibiotic_prophylaxis` — JSONB
- `postop_plan` — text
- `record_status` — `draft`, `signed`, `corrected`, `entered_in_error`
- `supersedes_id`

### hospitalization_records

- `encounter_id` (FK)
- `kennel_id` (FK na `rooms` tipa `hospitalization`)
- `admission_note_enc` — šifrovano
- `discharge_summary_enc` — šifrovano
- `discharge_date` — nullable
- `assigned_vet_id` (FK na `providers`)
- `assigned_tech_id` (FK na `providers`, nullable)
- `record_status` — `draft`, `signed`, `corrected`, `entered_in_error`
- `supersedes_id`

### hospitalization_progress_notes

- `hospitalization_record_id` (FK)
- `recorded_by` (FK na `providers`)
- `recorded_at` (timestamptz)
- `vital_signs` — JSONB (weight, temp, HR, RR, SpO2, BP, urine_output, appetite, water_intake, BCS, pain_score, attitude)
- `medications_given` — JSONB (lijek, doza, put, vrijeme, pump_rate)
- `fluid_therapy` — JSONB (tip, brzina, volumen, aditivi)
- `nursing_notes` — text
- `alerts` — JSONB (trend alerts, due medications)
- `record_status` — `draft`, `signed`, `corrected`, `entered_in_error`
- `supersedes_id`

---

## Preventivna medicina

### vaccinations

- `animal_identity_id` (FK)
- `encounter_id` (FK, nullable)
- `vaccine_name` — naziv vakcine
- `manufacturer` — proizvođač
- `batch_number` — batch
- `expiry_date` — rok trajanja
- `route` — `SC`, `IM`, `IN`, `ORAL`
- `site` — mjesto primjene
- `next_due_date` — sljedeći rok
- `protocol_ref` — referenca na protokol (JSONB)
- `reaction` — reakcija (ako ima)
- `administered_by` (FK na `providers`)
- `certificate_object_key` — ključ za digitalni certifikat

### deworming / preventive_treatments

- slična struktura kao vaccinations
- `product_name`, `active_ingredient`, `dose`, `frequency`, `next_due_date`

---

## Resursi (Rooms & Equipment)

### rooms

- `location_id` (FK)
- `name` — naziv prostorije
- `room_type` — `exam`, `surgery`, `hospitalization`, `imaging`, `lab`, `treatment`, `isolation`, `recovery`, `dental`, `ultrasound`, `endoscopy`
- `capacity` — broj životinja (za hospitalization)
- `active` — boolean
- `equipment` — JSONB: lista opreme u prostoriji

### equipment

- `location_id` (FK)
- `room_id` (FK, nullable) — ako je fiksna
- `name` — naziv
- `equipment_type` — `anesthesia_machine`, `monitor`, `ventilator`, `pump`, `ultrasound`, `xray`, `dental_unit`, `autoclave`, `centrifuge`, `analyzer`, `other`
- `serial_number` — serijski broj
- `maintenance_due` — sljedeći servis
- `active` — boolean

---

## Radno vrijeme i negativni intervali

Dostupnost se modeluje kroz dvije vrste intervala:

- **pozitivni intervali** definišu kada je resurs u principu dostupan: radno vrijeme lokacije (`location_opening_hours`), raspored angažmana (`engagement_schedules`) i dežurna smjena (`emergency_duty_shifts`);
- **negativni intervali** oduzimaju od dostupnosti: zatvaranje (`location_closures`), odsustvo (`provider_absences`), blokada resursa (`resource_blocks`), postojeći termin (`appointments`/`provider_busy_intervals`) i hospitalizacija (zauzeće kenela).

Konačna dostupnost je presjek pozitivnih intervala minus unija svih negativnih intervala. Svi vremenski rasponi se čuvaju kao `tstzrange`, a timezone se nosi na lokaciji (`locations.timezone`), ne na pojedinačnom intervalu — to je nužno za tačan obračun DST prelaza i "otvoreno sada".

---

## Geo podaci i privatnost

Koordinate lokacije (`latitude`, `longitude` na lokaciji, uz `geocode_status`) su javni podatak izveden iz javne adrese ordinacije i trajno se persistuju radi geo pretrage. **Koordinate vlasnika/životinje su tranzijentni ulaz u pretragu** — koriste se samo u trenutku upita, nikad se ne persistuju ni ne loguju, u skladu sa ustavom §6 (najmanja potrebna količina podataka).

---

## Jezici

`users.locale` je UI jezik korisničkog interfejsa i ne opisuje kliničku uslugu. `provider_languages` i `location_languages` opisuju jezik na kojem veterinarian ili lokacija stvarno pruža uslugu, sa nivoom znanja i statusom verifikacije. Ova dva koncepta se ne smiju poistovjetiti: vlasnik može imati UI na engleskom, a tražiti uslugu na njemačkom.

`location_species` — koje vrste lokacija tretira (za filtriranje u direktorijumu).

---

## FHIR / Veterinary mapiranje

| Interno | FHIR / Veterinary |
|---|---|
| animal_identity | Patient (sa AnimalPatient extension) |
| owner | RelatedPerson |
| provider | Practitioner |
| organization/location | Organization/Location |
| encounter | Encounter |
| clinical_note (SOAP) | Composition (SOAP profile) |
| anesthesia_record | Procedure (anesthesia) + Observation (monitoring) |
| surgery_record | Procedure (surgery) |
| hospitalization_record | Encounter (inpatient) |
| vaccination | Immunization |
| deworming | MedicationAdministration |
| allergy | AllergyIntolerance |
| medication | MedicationStatement / MedicationAdministration |
| condition | Condition |
| observation | Observation (vital signs) |
| appointment | Appointment |
| document | DocumentReference |
| consent grant | Consent |
| location opening hours | Location.hoursOfOperation |
| engagement schedule | PractitionerRole.availableTime |
| emergency duty shift | Schedule / Slot |
| location closure | Location.hoursOfOperation.notAvailable |
| provider absence | PractitionerRole.notAvailable |
| provider language | Practitioner.communication |
| species | Patient.species (extension) |
| breed | Patient.breed (extension) |
| microchip | Patient.identifier (microchip type) |
| room | Location (room type) |
| service | HealthcareService |

---

## Inventar (lijekovi i potrošni materijal)

### inventory_items

- `organization_id` (FK)
- `location_id` (FK, nullable)
- `name` — naziv
- `item_type` — `medication`, `vaccine`, `consumable`, `controlled_substance`, `diet`, `other`
- `active_ingredient` — aktivna supstanca (za lijekove)
- `concentration` — koncentracija (npr. `50mg/ml`)
- `unit` — `vial`, `tablet`, `ml`, `mg`, `box`, `bag`
- `current_stock` — trenutno stanje
- `min_stock` — minimum za alert
- `max_stock` — maksimum
- `batch_tracking` — boolean (da li se traku batch)
- `requires_prescription` — boolean
- `controlled_substance_schedule` — ako je kontrolisana supstanca
- `supplier_id` — dobavljač
- `cost_per_unit` — cijena
- `selling_price` — prodajna cijena

### inventory_movements

- `item_id` (FK)
- `movement_type` — `receipt`, `dispense`, `administration`, `waste`, `adjustment`, `transfer`, `return`
- `quantity` — količina (pozitivna/negativna)
- `batch_number` — batch (ako je batch_tracking)
- `expiry_date` — rok trajanja
- `reference_type` — `appointment`, `encounter`, `purchase_order`, `manual`
- `reference_id` — ID reference
- `performed_by` (FK na `providers`/`users`)
- `notes` — napomena
- **Trigger odbija UPDATE/DELETE** — samo append