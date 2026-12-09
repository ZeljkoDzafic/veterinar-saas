# Plan implementacije: Practice Experience (002)

## Arhitekurni pristup

Nadograđuje se na 001-core-platform. Svi domenski servisi, modeli, policije i migracije postoje. Ovaj plan pokriva **samo UI/UX sloj**: Filament resurse, stranice, akcije, widgeti, javni web (Blade+Alpine), portal (Blade+Alpine), mobilna aplikacija (Flutter).

## Paralelni rad više agenata

Kao u 001, primjenjuje se protokol iz `tasks.md` § "Paralelni rad više agenata":
- Svaki agent radi na **jednom tasku** po sesiji.
- Ne izlazi iz fajlova/domena navedenih uz task.
- Ako posao prirodno vodi u Policy, RLS, booking transakciju ili `access_audit_logs` — stani, to je posao za jak model (001).
- Pokreni verify komande (Pint, PHPStan, testovi) prije nego kažeš da je gotovo.

## Faze isporuke (PX faze)

| Faza | Opis | Trajanje | Zavisi od |
|---|---|---|---|
| **PX-A** | Kalendar, termini, dashboard (VX-01, VX-02, VX-03) | 3-4 sedmice | 001 T3, T6, T13 gotovi |
| **PX-B** | Klinički unos: SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija (VX-07, VX-08, VX-09) | 4-5 sedmici | 001 T4, T5, T7 gotovi |
| **PX-C** | Naplata, inventar (VX-04, VX-10) | 3-4 sedmice | 001 T8, T9 gotovi |
| **PX-D** | Javni booking, portal vlasnika (VX-05, VX-06) | 3-4 sedmice | 001 T9, T10, T12 gotovi |
| **PX-E** | Prevodivost panela (VX-11) | 2-3 sedmice | PX-A (baza UI) |
| **PX-F** | Mobilna aplikacija vlasnika (Flutter) | 4-5 sedmice | PX-D (API) |

Ukupno: ~19-25 sedmica (paralelno sa 001 zadnjim fazama).

## Tehnički detalji po fazi

### PX-A: Kalendar, termini, dashboard

**Filament Practice Panel — Kalendar (VX-01)**
- `app/Filament/Practice/Pages/Calendar.php` — FullCalendar.js integracija (Livewire component)
- Podaci: `AppointmentQueryBuilder` sa `with(['animal', 'owner', 'provider', 'room', 'service'])`
- Filtre: lokacija, veterinarian, prostorija, status, datumski raspon
- Akcije na klik: `ViewAppointment` (modal ili stranica)
- Drag-and-drop: **izvan opsega** (poseban ADR)

**Filament Practice Panel — Termini (VX-02)**
- `app/Filament/Practice/Resources/AppointmentResource.php` — List + View + Actions
- Tabovi: Danas, Zahtjevi, Nadolazeći, Prošli, Svi, Hospitalizacija
- Akcije: `ConfirmAction` (IndirectBookingService), `RejectAction`, `CheckInAction`, `StartAction`, `CompleteAction`, `CancelAction` (sa razlogom), `NoShowAction`, `RescheduleAction` (waitlist integracija)
- `AppointmentLifecycleService` za tranzicije (postojeći u 001)

**Filament Practice Panel — Dashboard (VX-03)**
- `app/Filament/Practice/Pages/Dashboard.php` — Widgeti
- Widgeti: `TodaysAppointmentsWidget`, `PendingRequestsWidget`, `CompletedTodayWidget`, `NoShowWidget`, `HospitalizedWidget`, `VaccinationsTodayWidget`, `RevenueWidget`
- Svaki widget: `canView()` provjerava policy

### PX-B: Klinički unos

**SOAP bilješke (VX-02 proširenje)**
- `app/Filament/Practice/Resources/ClinicalNoteResource.php` — sa šablonima
- Form: `Select` za `note_template` (wellness, vaccination, surgery, emergency, hospitalization, recheck, custom)
- Textarea polja za S/O/A/P + `Repeater` za vitalne parametere (validacija po vrsti)
- Akcije: `SignAction` (potpisuje, postavlja `signed_at`, status=signed), `CorrectAction` (nova verzija sa `supersedes_id`)

**Anestezija (VX-09)**
- `app/Filament/Practice/Resources/AnesthesiaRecordResource.php`
- Form: `Select` za ASA status, `Repeater`/`JSON` polja za protokole, `Repeater` za monitoring intervali
- Akcije: `SignAction`, `CorrectAction`

**Kirurgija (VX-09)**
- `app/Filament/Practice/Resources/SurgeryRecordResource.php`
- Form: `Textarea` za proceduru/tehničku, `Select` za kirurga/anesteziologa/asistenta, `Checkbox` za komplikacije/drenažu/antibiotik
- Akcije: `SignAction`, `CorrectAction`

**Hospitalizacija (VX-08)**
- `app/Filament/Practice/Pages/KennelBoard.php` — vizuelni board (grid kenela)
- `app/Filament/Practice/Resources/HospitalizationRecordResource.php`
- Progress notes: `app/Filament/Practice/Resources/HospitalizationProgressNoteResource.php`
- Form: vitalni parametri (validacija po vrsti), lijekovi (doziranje po kg, CRI kalkulator u Livewire), fluidoterapija
- Alerti: Livewire poll svakih 30s za trending i due lijekove
- `DischargeAction` generiše discharge summary PDF

**Vakcinacija (VX-07)**
- `app/Filament/Practice/Resources/VaccinationResource.php`
- Form: `Select` za vakcinu (iz kataloga), batch, expiry, route, site; `next_due_date` auto-populate
- Akcije: `RecordAction` (generiše certifikat, šalje podsjetnike), `CertificateAction` (preuzmi PDF), `BatchRecallAction`

### PX-C: Naplata, inventar

**Naplata (VX-04)**
- `app/Filament/Practice/Resources/PriceItemResource.php` — cjenovnik
- `app/Filament/Practice/Resources/InvoiceResource.php` — fakture sa `CreateInvoiceAction` (iz termina/procedure)
- `app/Filament/Practice/Resources/PaymentResource.php` — uplate (gotovina/kartica/transfer)
- `FiscalizeAction` na Invoice (FiscalizationRouter)
- `InstallmentPlanAction` (VX-04a) na neplaćenoj fakturi

**Inventar (VX-10)**
- `app/Filament/Practice/Resources/InventoryItemResource.php` — šifarnik
- `app/Filament/Practice/Resources/InventoryMovementResource.php` — dnevnik (read-only, samo Create)
- `ReceiveAction`, `DispenseAction` (sa doziranjem po kg), `WasteAction`, `CountAction`
- `LowStockWidget`, `ExpiryWidget`, `BatchRecallWidget` na dashboardu
- `PurchaseOrderResource` (VX-10 nastavak)

### PX-D: Javni booking, portal

**Javni web (Blade + Alpine) — Javni profil ordinacije**
- `resources/views/public/practice/{slug}.blade.php` — profil sa uslugama, cijenama, timom, slikama
- `resources/views/public/booking/*.blade.php` — tok: usluga → datum → slot → OTP → potvrda
- `PublicBookingController` — `show`, `slots`, `confirm` (IndirectBookingService)

**Portal vlasnika (Blade + Alpine + Sanctum)**
- `routes/portal.php` — middleware `auth:portal`, `verified`
- `PortalController` — dashboard, appointments, animals, vaccinations, medications, consent, export
- `AnimalController` — zdravstvena kartica (read-only), vakcinacije, certifikati
- `ConsentController` — grant/revoke granularno

### PX-E: Prevodivost panela

**Jezici:** bs, sr, sr-Cyrl, hr, sl, mk, en

**Fajlovi za prevesti:**
- `lang/bs/practice.php`, `lang/sr/practice.php`, `lang/sr-Cyrl/practice.php`, `lang/hr/practice.php`, `lang/sl/practice.php`, `lang/mk/practice.php`, `lang/en/practice.php`
- `lang/*/portal.php` (portal vlasnika)
- `lang/*/public.php` (javni web)
- `mobile/lib/l10n/app_*.arb` (Flutter)

**Test pariteta:** `tests/Unit/Locale/PracticeLocaleParityTest.php` — provjerava identičan skup ključeva.

**Filament lokalizacija:**
- Svi `Label`, `Heading`, `Column`, `Action` labele kroz `__('practice.key')`
- `SetUiLocale` middleware postavlja `app()->setLocale()` po requestu
- `Filament::serveLocale()` za fallback

### PX-F: Mobilna aplikacija vlasnika (Flutter)

**Struktura (mobile/lib/):**
```
screens/
  directory_screen.dart        # pretraga ordinacija po vrsti
  emergency_screen.dart        # hitna pomoć (tab)
  portal_screen.dart           # moji termini, životinje
  practice_detail_screen.dart
  animal_detail_screen.dart    # zdravstvena kartica
  vaccination_screen.dart      # certifikat, podsjetnici
  medication_screen.dart       # lijekovi, refill
  consent_screen.dart          # saglasnosti
  settings_screen.dart
models/
  animal.dart
  appointment.dart
  vaccination.dart
  medication.dart
  practice.dart
  emergency.dart
api/
  veterinarian_api.dart        # klijent za /public/* + portal API
theme/
  app_theme.dart
  vet_tokens.dart
widgets/
  vet_widgets.dart
l10n/
  app_*.arb (7 jezika)
```

**Ključne značajke:**
- Tri taba: Ordinacije, Moj portal, Hitna pomoć (isti UX kao dental)
- Hitna pomoć: UVIJEK dostupna, telefon prije bookinga
- Offline-first: certifikati, lijekovi, termini keširani lokalno
- Push notifikacije: FCM/APNs za podsjetnike (vakcinacija, termini, lijekovi)

## Test strategija (PX)

- **Filament Feature testovi:** `Livewire::test()` za sve resurse, stranice, akcije
- **HTTP testovi:** javni booking, portal, API endpointi
- **Browser testovi (Playwright):** kritični tokovi — booking, consent, certifikat download, kennel board
- **Property-based:** validacija vitalnih parametara po vrsti, CRI kalkulator, doziranje po kg
- **Tenant isolation:** svaki test dokazuje izolaciju (isti obrazac kao 001 T105)

## Migracije i schema

Sve tabele već postoje iz 001. Ovaj plan **ne dodaje nove migracije** osim ako specifično navedeno (npr. `invoice_installments` u VX-04a). `db/schema.sql` se **ne mijenja** u ovoj specifikaciji.

## Definicija gotovosti (Definition of Done) za PX task

1. Filament resurs/stranica/akcija implementiran i testiran (`Livewire::test`)
2. Policy provjere rade (tenant izolacija + autorizacija)
3. Audit event se upisuje (provjeren testom)
4. Nema zakucanog teksta (provjeren grepop)
5. Pint čist, PHPStan čist, testovi zeleni
6. Dokumentovan u `CHANGELOG.md` (ako postoji) ili commit poruka

## Rizici i mitigacije

| Rizik | Mitigacija |
|---|---|
| FullCalendar.js integracija u Filament | Koristi `Livewire\FullCalendar` wrapper ili custom Alpine component; testiraj na mobile viewport |
| CRI kalkulator u Livewire (real-time) | Debounce 300ms, validacija na serveru, fallback na server-side kalkulaciju |
| Batch recall upiti (performance) | Indeks na `vaccinations.batch_number`, materializovani view za brzu pretragu |
| Prevodivost (7 jezika × 200+ ključeva) | CSV export/import za prevodioce, CI gate pariteta |
| Mobilna aplikacija offline sync | Watermill pattern: local-first, sync kad online; conflict resolution: server wins za kliničke podatke |