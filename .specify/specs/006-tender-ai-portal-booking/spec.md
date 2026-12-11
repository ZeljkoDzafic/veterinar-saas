# Spec 006: Tender P0 — AI nacrt bilješke, zakazivanje kroz portal, mobilni backend

Status: implementirano u grani `feat/tender-ai-portal-booking` (čeka pregled). Sav izlaz i pravila su preporuka za ljudski pregled, ne definitivan zaključak. Izvor zahtjeva: `TENDER-VETERINAR-ANALIZA-2026-12.md` (P0-6, P0-8, P0-9, P0-10); procjene u toj analizi su NEPOTVRĐENE, a tekst tenderske dokumentacije nije pravno provjeren.

## 1. AI nacrt kliničke bilješke (P0-6, ADR-0017)

### Scenarij
Veterinar u kartonu (SOAP) diktira/ukuca slobodan tekst. Ako je funkcija uključena, "Generiši nacrt" vraća uredniji tekst ISTOG sadržaja. Nacrt ostaje van kartona; veterinar ga pregleda, izmijeni, pa izričito "Potvrdi i umetni" u polje S, O ili P (nikad A, procjena/dijagnoza). Zapis i dalje sam snima i potpisuje.

### Pravila (preporuka, ne pravni savjet)
- Ustav §1: AI ne dijagnosticira, ne preporučuje terapiju ni doze, ne izmišlja činjenice. Prompt to zabranjuje; `OutputGuard` odbija izlaz sa dijagnostičkim/terapijskim izrazom ili BROJEM kojeg nema u ulazu (izmišljena težina, temperatura, doza). Heuristika, ne dokaz: ljudska potvrda je jedina stvarna kontrola.
- Ustav §4: servis nema put upisa u `clinical_records`; `accept()` samo vraća tekst koji je čovjek pregledao i bilježi potvrdu.
- Minimizacija: `PiiRedactor` uklanja e-mail, telefon, duge šifre (JMBG, 15-cifreni mikročip) i imena koja pozivalac preda (vlasnik); nema garancije za svako ime u slobodnom tekstu.
- Pravilo 7: audit `ai.note_draft.generated|rejected|confirmed|discarded` nosi samo provajder, model, verziju prompta, dužine, broj redakcija, `edited`. Nikad tekst.
- Ustav §7: nema treninga na zdravstvenim podacima.
- Isključeno po defaultu: `AI_NOTE_DRAFT_ENABLED=false`; bez `ANTHROPIC_API_KEY` je `NullAiGateway` (nikad mrežni poziv); UI sekcija se ne prikazuje dok je isključeno. Ključ u repou ne postoji.
- Izvan obima ove isporuke (tender 2.11 traži više): asistencija dijagnostici, analiza kliničkih podataka, predlog dijagnostičkih postupaka i terapijskih protokola. To NIJE izgrađeno i ne smije se graditi bez zasebnog odobrenja modela pristupa, kliničkog sadržaja i dobavljača (VS-07).

### Model podataka
Nema nove tabele (nacrt se ne čuva). Audit u `audit_logs` (`entity_type = ai_note_draft`).

### Acceptance
`tests/Feature/Ai/NoteDraftServiceTest`, `tests/Unit/Ai/OutputGuardAndRedactorTest`, `tests/Feature/Filament/ClinicalRecordAiSectionTest` (fake provider, bez mreže).

## 2. Zakazivanje kroz portal za prijavljenog vlasnika (P0-8)

### Scenarij
Vlasnik (OTP token, jedna ambulanta) vidi usluge koje se smiju zakazati online, veterinare, slobodne termine po usluzi/veterinaru (najviše 14 dana), rezerviše termin za SVOG ljubimca i otkazuje ga postojećim `POST /portal/appointments/{id}/cancel`.

### Pravila autorizacije
- Ambulanta dolazi iz verifikovanog reda vlasnika, nikad iz zahtjeva. Tijelo ne prima `organization_id`, `owner_id`, `room_id` ni `status` (ignorišu se).
- Vlasnik NEMA RLS pravo upisa u `appointments` (ostaje SELECT-only). Upis radi samo `OwnerBookingService` u kontekstu te ambulante, kroz isti `SchedulingService::bookAppointment` kao osoblje (provjera resursa, DB exclusion constraint, transakcija; Ustav §5).
- Klijent bira samo termin koji sistem nudi: servis ga ponovo izračuna iz slobodnih termina (raspored, odsustva, minimalni predstojeći rok, konflikti); soba se bira na serveru i ne izlaže vlasniku.
- Usluge: aktivne, ne hitne/hirurške/hospitalizacijske, `booking_mode` `direct|indirect`; vrsta ljubimca mora biti dozvoljena (`allowed_species`).
- `direct` usluga se potvrđuje odmah SAMO ako je bar jedan resurs rezervisan (`PORTAL_BOOKING_AUTO_CONFIRM_DIRECT`), inače i `indirect` ostaju `requested` za osoblje. Najviše `PORTAL_BOOKING_MAX_ACTIVE` (5) budućih termina po vlasniku; `throttle:10,1` na upisu.
- Audit: `portal.appointment_booked`.

### API
`GET /portal/booking/services|practitioners|slots`, `POST /portal/appointments` (u `openapi.yaml`, obje kopije).

### Acceptance
`tests/Feature/Portal/OwnerBookingTest` (uklj. dvostruka rezervacija 409, oslobađanje nakon otkazivanja, tuđi ljubimac 404, vlasnik bez direktnog INSERT-a).

### Ispravka usput
`App\Models\Schedule` je imao `'time'` cast (nije valjan Eloquent cast), pa je `SchedulingService::getAvailableSlots` (i javni `/public/{slug}/booking/slots`) padao čim postoji raspored. Cast uklonjen (kolone ostaju stringovi `HH:MM:SS`).

## 3. Mobilni backend (P0-9, P0-10)

Migracija `0050_01_01_000060_create_owner_mobile_features`: 4 tenant tabele (FORCE RLS, `organization_id` = ambulanta vlasnika), vlasničke politike aditivne.

| Tabela | Svrha | Vlasnik (RLS) |
|---|---|---|
| `owner_favorites` | omiljena javna ambulanta ili veterinar vlastite ambulante | SELECT/INSERT/DELETE vlastitih |
| `lost_pet_reports` | prijava izgubljenog ljubimca | SELECT/INSERT/UPDATE vlastitih; INSERT/UPDATE samo za vlastitu životinju (WITH CHECK) |
| `animal_public_profiles` | javni QR profil (opt-in) | SELECT/INSERT/UPDATE vlastitih, samo za vlastitu životinju |
| `promo_banners` | promo baneri ambulante | samo SELECT aktivnih baner(a) vlastite ambulante |

### Privatnost (jak model, preporuka za pregled)
- Javni odgovori (`GET /public/lost-pets[/{id}]`, `GET /public/pet-profiles/{token}`, `GET /pet/{token}`) idu kroz `PublicPetPresenter` allow-listu: vrsta, rasa, boja, spol; ime i mikročip SAMO uz opt-in vlasnika; kontakt je telefon/naziv/grad AMBULANTE. Nikad ime, telefon, e-mail, adresa, JMBG vlasnika, koordinate, fotografije, interni ID-evi.
- Koordinate se ne primaju ni ne čuvaju (ADR-0009, Ustav §6); područje je opisni tekst. Slobodni tekst prijave prolazi `PiiRedactor` pri upisu.
- QR token: 192 bita, u bazi samo SHA-256 (`token_hash`) i šifrovan token (da vlasnik može ponovo prikazati QR); opoziv (isključenje) i rotacija čine stari token nevažećim; nepoznat/isključen/rotiran je isti 404; bez keša, `X-Robots-Tag: noindex`, `Referrer-Policy: no-referrer`; `throttle` na javnim rutama.
- Javna lista izgubljenih prikazuje samo aktivne prijave mlađe od `PORTAL_LOST_PET_PUBLIC_DAYS` (60).
- Favoriti: veterinar se bira samo iz vlastite ambulante (javni direktorijum ne izlaže ID-eve veterinara); ambulanta samo ako je objavljena u direktorijumu.
- Baneri: admin ambulante unosi u Practice panelu (`PromoBannerResource`), samo `https://` adrese (i na ulazu i pri izlazu); API vraća samo aktivne u vremenskom prozoru: `GET /public/{slug}/banners`, `GET /portal/banners`.

### Audit
`CHANGE_AUDITED`: `LostPetReport`, `AnimalPublicProfile`, `PromoBanner` (imena polja, nikad vrijednosti). Portal: `portal.favorite_added|removed`, `portal.lost_pet_reported|resolved`, `portal.pet_profile_enabled|rotated|disabled`.

### Acceptance
`tests/Feature/Portal/OwnerMobileFeaturesTest`, `tests/Feature/TenantIsolation/MobileFeaturesRlsTest`, `tenant-tables.php` (generisani `TenantIsolationSuiteTest`), `tests/Feature/Filament/PromoBannerResourceTest`, `SchemaDriftTest` (`db/schema.sql`).
