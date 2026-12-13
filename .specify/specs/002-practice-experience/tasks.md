# Izvršivi backlog: Practice Experience (002)

> NAPOMENA (2026-12-13): isto kao u 001: oznake `[ ]` i brojač `Završeno` nisu održavani; stanje je u `004-competitive-parity/tasks.md` (FAZA 8) i `CHANGELOG.md`.

Ovaj fajl je nastavak na [001-core-platform/tasks.md](../001-core-platform/tasks.md). Ista pravila važe: jedan task po sesiji, model routing po AGENTS.md, verify prije gotovo.

## Mapa grupa

| Grupa | Naslov | Produktna faza | Broj taskova | Završeno |
|---|---|---|---|---|
| PX-A | Kalendar, termini, dashboard | P1 | 8 | 0 |
| PX-B | Klinički unos: SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija | P1 | 12 | 0 |
| PX-C | Naplata, inventar | P1/P2 | 8 | 0 |
| PX-D | Javni booking, portal vlasnika | P2 | 10 | 0 |
| PX-E | Prevodivost panela | P1 | 6 | 0 |
| PX-F | Mobilna aplikacija vlasnika (Flutter) | P2 | 10 | 0 |
| **Ukupno** | | | **54** | **0** |

---

## PX-A — Kalendar, termini, dashboard

### PX-A01 — Filament Calendar stranica (FullCalendar.js)

- **Prioritet:** P0
- **Faza:** PX-A
- **Zavisi od:** 001 T601, T602, T603, T1301
- **Fajlovi:** `app/Filament/Practice/Pages/Calendar.php`, `resources/views/filament/practice/pages/calendar.blade.php`, `app/Http/Livewire/Practice/Calendar.php`
- **Spec:** [spec.md — VX-01](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - prikazuje današnji dan sa kolona po veterinarianu/prostoriji;
  - termini kao blokovi u boji statusa, crvena linija "sada";
  - filtri: lokacija, veterinarian, prostorija, status, datumski raspon;
  - klik na termin otvara `ViewAppointment` modal.
- **Verify:** `docker compose exec app php artisan test --filter=CalendarPageTest`
- **Status:** [ ]

### PX-A02 — AppointmentResource: lista sa tabovima i akcijama

- **Prioritet:** P0
- **Faza:** PX-A
- **Zavisi od:** PX-A01
- **Fajlovi:** `app/Filament/Practice/Resources/AppointmentResource.php`, `app/Filament/Practice/Resources/AppointmentResource/Pages/*.php`
- **Spec:** [spec.md — VX-02](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - tabovi: Danas, Zahtjevi, Nadolazeći, Prošli, Svi, Hospitalizacija;
  - akcije: Confirm, Reject, CheckIn, Start, Complete, Cancel (sa razlogom), NoShow, Reschedule;
  - nema Edit stranice; sve izmjene kroz akcije/servise.
- **Verify:** `docker compose exec app php artisan test --filter=AppointmentResourceTest`
- **Status:** [ ]

### PX-A03 — AppointmentLifecycleService i tranzicije

- **Prioritet:** P0
- **Faza:** PX-A
- **Zavisi od:** 001 T604, PX-A02
- **Fajlovi:** `app/Domain/Scheduling/AppointmentLifecycleService.php`, `app/Domain/Scheduling/Exceptions/*`
- **Spec:** [spec.md — VX-02](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - `confirm()`, `checkIn()`, `start()`, `complete()`, `cancel()`, `noShow()`, `reschedule()`;
  - svaka metoda validira dozvoljene tranzicije, baca `InvalidAppointmentTransitionException`;
  - upisuje audit `appointment.status_changed` sa `{from, to}`.
- **Verify:** `docker compose exec app php artisan test --filter=AppointmentLifecycleTest`
- **Status:** [ ]

### PX-A04 — Waitlist integracija u Reschedule/Cancel

- **Prioritet:** P1
- **Faza:** PX-A
- **Zavisi od:** 001 T607, PX-A03
- **Fajlovi:** `app/Domain/Scheduling/WaitlistService.php`, `app/Filament/Practice/Resources/AppointmentResource/Actions/*.php`
- **Spec:** [spec.md — VX-02](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - otkazivanje/premještanje nudi slot prvom na waitlisti za tu uslugu/veterinara/datum;
  - notifikacija (email/SMS/WhatsApp) sa vremenskim rokom za potvrdu.
- **Verify:** `docker compose exec app php artisan test --filter=WaitlistIntegrationTest`
- **Status:** [ ]

### PX-A05 — Dashboard widgeti

- **Prioritet:** P0
- **Faza:** PX-A
- **Zavisi od:** PX-A02
- **Fajlovi:** `app/Filament/Practice/Pages/Dashboard.php`, `app/Filament/Practice/Widgets/*.php`
- **Spec:** [spec.md — VX-03](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - widgeti: TodaysAppointments, PendingRequests, CompletedToday, NoShow30d, Hospitalized, VaccinationsToday, Revenue;
  - svaki `canView()` provjerava `AppointmentPolicy::viewAny` / `InvoicePolicy::viewAny`.
- **Verify:** `docker compose exec app php artisan test --filter=DashboardWidgetTest`
- **Status:** [ ]

### PX-A06 — Današnji raspored widget (sa akcijama prijema)

- **Prioritet:** P0
- **Faza:** PX-A
- **Zavisi od:** PX-A05
- **Fajlovi:** `app/Filament/Practice/Widgets/TodaysScheduleWidget.php`
- **Spec:** [spec.md — VX-03](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - tabela: vrijeme, životinja, vlasnik, veterinarian, prostorija, status, akcije (CheckIn, Start, Complete);
  - real-time update (Livewire poll 30s).
- **Verify:** `docker compose exec app php artisan test --filter=TodaysScheduleWidgetTest`
- **Status:** [ ]

### PX-A07 — Zahtjevi koji čekaju widget

- **Prioritet:** P0
- **Faza:** PX-A
- **Zavisi od:** PX-A05
- **Fajlovi:** `app/Filament/Practice/Widgets/PendingRequestsWidget.php`
- **Spec:** [spec.md — VX-03](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - lista `requested` termina sa akcijama Confirm/Reject;
  - brojka u headeru navigacije.
- **Verify:** `docker compose exec app php artisan test --filter=PendingRequestsWidgetTest`
- **Status:** [ ]

### PX-A08 — No-show i cancellation policy postavke

- **Prioritet:** P1
- **Faza:** PX-A
- **Zavisi od:** 001 T604, PX-A02
- **Fajlovi:** `app/Domain/Scheduling/CancellationPolicy.php`, `config/scheduling.php`, `app/Filament/Practice/Resources/LocationResource/*`
- **Spec:** [spec.md — VX-02](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `cancellation_notice_hours` po lokaciji (default 24h);
  - `no_show_fee` po usluzi (opcionalno);
  - vlasnik ne može otkazati u portalu ako je prošao rok.
- **Verify:** `docker compose exec app php artisan test --filter=CancellationPolicyTest`
- **Status:** [ ]

---

## PX-B — Klinički unos

### PX-B01 — ClinicalNoteResource: SOAP sa šablonima

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T402
- **Fajlovi:** `app/Filament/Practice/Resources/ClinicalNoteResource.php`, `app/Filament/Practice/Resources/ClinicalNoteResource/Pages/*.php`
- **Spec:** [spec.md — VX-02 (proširenje)](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - form: `Select` note_template, 4 textarea (S/O/A/P), `Repeater` vitalni parametri;
  - akcije: Sign (potpisuje, status=signed), Correct (nova verzija sa supersedes_id);
  - validacija vitalnih parametara po vrsti (T303).
- **Verify:** `docker compose exec app php artisan test --filter=ClinicalNoteResourceTest`
- **Status:** [ ]

### PX-B02 — AnesthesiaRecordResource

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T403
- **Fajlovi:** `app/Filament/Practice/Resources/AnesthesiaRecordResource.php`, `app/Filament/Practice/Resources/AnesthesiaRecordResource/Pages/*.php`
- **Spec:** [spec.md — VX-09](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - form: ASA status (I-V+E), JSON/Repeater za protokole, Repeater monitoring intervali;
  - akcije: Sign, Correct;
  - potpisani zapis = nepromjenjiv.
- **Verify:** `docker compose exec app php artisan test --filter=AnesthesiaRecordResourceTest`
- **Status:** [ ]

### PX-B03 — SurgeryRecordResource

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T404
- **Fajlovi:** `app/Filament/Practice/Resources/SurgeryRecordResource.php`, `app/Filament/Practice/Resources/SurgeryRecordResource/Pages/*.php`
- **Spec:** [spec.md — VX-09](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - form: procedura, tehnička, kirurg/anesteziolog/asistent, komplikacije, zavoj, drenaža, antibiotik, postop plan;
  - akcije: Sign, Correct;
  - potpisani zapis = nepromjenjiv.
- **Verify:** `docker compose exec app php artisan test --filter=SurgeryRecordResourceTest`
- **Status:** [ ]

### PX-B04 — HospitalizationRecordResource i KennelBoard stranica

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T701, T702
- **Fajlovi:** `app/Filament/Practice/Pages/KennelBoard.php`, `app/Filament/Practice/Resources/HospitalizationRecordResource.php`
- **Spec:** [spec.md — VX-08](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `KennelBoard`: grid kenela sa životinjom, statusom, zaduženim osobljem; klik otvara progress notes;
  - `HospitalizationRecordResource`: admission, discharge, assigned vet/tech.
- **Verify:** `docker compose exec app php artisan test --filter=KennelBoardTest`
- **Status:** [ ]

### PX-B05 — HospitalizationProgressNoteResource

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** PX-B04, 001 T702, T703, T704
- **Fajlovi:** `app/Filament/Practice/Resources/HospitalizationProgressNoteResource.php`
- **Spec:** [spec.md — VX-08](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - form: vitalni parametri (validacija po vrsti), lijekovi (doziranje po kg, CRI kalkulator Livewire), fluidoterapija;
  - alerti: trending (temperatura, BP, urine output), due lijekovi (poll 30s);
  - akcije: Sign, Correct.
- **Verify:** `docker compose exec app php artisan test --filter=HospitalizationProgressNoteTest`
- **Status:** [ ]

### PX-B06 — DischargeSummaryAction (PDF generisanje)

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** PX-B05, 001 T705
- **Fajlovi:** `app/Filament/Practice/Resources/HospitalizationRecordResource/Actions/DischargeAction.php`, `app/Domain/Hospitalization/DischargeSummaryService.php`
- **Spec:** [spec.md — VX-08](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - generiše PDF: životinja, vlasnik, dijagnoza, lijekovi za kući, preporuke, kontrolni termin;
  - automatski zakazuje kontrolni termin ako je u planu;
  - šalje PDF vlasniku (email/portal).
- **Verify:** `docker compose exec app php artisan test --filter=DischargeSummaryTest`
- **Status:** [ ]

### PX-B07 — VaccinationResource

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T501, T503
- **Fajlovi:** `app/Filament/Practice/Resources/VaccinationResource.php`
- **Spec:** [spec.md — VX-07](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - form: vakcina (Select iz kataloga), batch, expiry, route, site; `next_due_date` auto;
  - akcije: Record (generiše certifikat, šalje podsjetnike), Certificate (PDF download), BatchRecall;
  - certifikat verifikovan na `/public/certificates/{token}`.
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationResourceTest`
- **Status:** [ ]

### PX-B08 — VaccinationCertificateService (PDF + QR)

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T503, PX-B07
- **Fajlovi:** `app/Domain/Preventive/VaccinationCertificateService.php`, `resources/views/pdf/vaccination-certificate.blade.php`
- **Spec:** [spec.md — VX-07](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - PDF sa: životinja, vlasnik, vakcine (datum, batch, rok), veterinarian potpis, QR kod;
  - QR vodi na `/public/certificates/{token}` (javno, bez prijave);
  - token jednokratan, ističe.
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationCertificateServiceTest`
- **Status:** [ ]

### PX-B09 — BatchRecallAction (identifikacija životinja po batch-u)

- **Prioritet:** P1
- **Faza:** PX-B
- **Zavisi od:** 001 T504, PX-B07
- **Fajlovi:** `app/Filament/Practice/Resources/VaccinationResource/Actions/BatchRecallAction.php`, `app/Domain/Preventive/BatchRecallService.php`
- **Spec:** [spec.md — VX-07](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - unos batch broja → lista svih životinja primljenih tim batchem (ime, vlasnik, kontakt, datum);
  - export CSV za kontaktiranje.
- **Verify:** `docker compose exec app php artisan test --filter=BatchRecallTest`
- **Status:** [ ]

### PX-B10 — VaccinationReminderCommand (podsjetnici 7/3/1 dan)

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T501, PX-B07
- **Fajlovi:** `app/Console/Commands/VaccinationReminderCommand.php`, `config/vaccination.php`
- **Spec:** [spec.md — VX-07](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - daily command šalje podsjetnike (email/SMS/WhatsApp) 7, 3, 1 dan prije `next_due_date`;
  - deduplicacija: isti vlasnik + životinja + vakcina = jedna poruka po roku;
  - log u `notification_log` sa `channel` i `status`.
- **Verify:** `docker compose exec app php artisan test --filter=VaccinationReminderTest`
- **Status:** [ ]

### PX-B11 — MedicationDosingLivewire (CRI kalkulator u formi)

- **Prioritet:** P0
- **Faza:** PX-B
- **Zavisi od:** 001 T803, PX-B05
- **Fajlovi:** `app/Http/Livewire/Practice/MedicationDosing.php`, `app/Domain/Inventory/DosageCalculator.php`
- **Spec:** [spec.md — VX-08](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - unos težine (kg) + koncentracija lijeka → automatski izračun doze (mg/kg → ml/tablete);
  - CRI: mg/kg/h → ml/h za pumpu;
  - debounce 300ms, validacija na serveru.
- **Verify:** `docker compose exec app php artisan test --filter=MedicationDosingLivewireTest`
- **Status:** [ ]

### PX-B12 — FluidTherapyCalculator (Livewire komponenta)

- **Prioritet:** P1
- **Faza:** PX-B
- **Zavisi od:** 001 T704, PX-B05
- **Fajlovi:** `app/Http/Livewire/Practice/FluidTherapyCalculator.php`, `app/Domain/Hospitalization/FluidCalculator.php`
- **Spec:** [spec.md — VX-08](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - unos: tip fluida, težina, brzina (ml/kg/h), aditivi (KCl, Mg) → ukupni volumen, brzina pumpa, količina aditiva;
  - elektroliti: unos Na/K → kalkulacija korekcije.
- **Verify:** `docker compose exec app php artisan test --filter=FluidTherapyCalculatorTest`
- **Status:** [ ]

---

## PX-C — Naplata, inventar

### PX-C01 — PriceItemResource (cjenovnik)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** 001 T803
- **Fajlovi:** `app/Filament/Practice/Resources/PriceItemResource.php`
- **Spec:** [spec.md — VX-04](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - CRUD: naziv, tip usluge, cijena, PDV kategorija, fiskalni kod;
  - `ChangeAuditObserver` za svaku promjenu cijene.
- **Verify:** `docker compose exec app php artisan test --filter=PriceItemResourceTest`
- **Status:** [ ]

### PX-C02 — InvoiceResource (kreiranje iz termina/procedure)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** 001 T803, PX-C01
- **Fajlovi:** `app/Filament/Practice/Resources/InvoiceResource.php`, `app/Domain/Billing/InvoiceService.php`
- **Spec:** [spec.md — VX-04](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - `CreateInvoiceAction`: bira termin/procedure/vakcinaciju → automatski popunjava stavke iz cjenovnika;
  - fiskalizacija: `FiscalizeAction` (FiscalizationRouter fail-closed);
  - faktura se ne mijenja nakon fiskalizacije.
- **Verify:** `docker compose exec app php artisan test --filter=InvoiceResourceTest`
- **Status:** [ ]

### PX-C03 — PaymentResource (uplate)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** PX-C02
- **Fajlovi:** `app/Filament/Practice/Resources/PaymentResource.php`, `app/Domain/Billing/PaymentService.php`
- **Spec:** [spec.md — VX-04](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - načini: gotovina, kartica (Monri/Skrill), transfer, ostalo;
  - `markPaid()` u transakciji sa fiskalizacijom (nema plaćene-nefiskalizovane);
  - popusti sa dozvolom (owner_admin/finance).
- **Verify:** `docker compose exec app php artisan test --filter=PaymentResourceTest`
- **Status:** [ ]

### PX-C04 — InvoiceInstallmentAction (plan otplate)

- **Prioritet:** P2
- **Faza:** PX-C
- **Zavisi od:** PX-C02, 001 T803
- **Fajlovi:** `app/Filament/Practice/Resources/InvoiceResource/Actions/InstallmentPlanAction.php`, `app/Domain/Billing/InstallmentService.php`
- **Spec:** [spec.md — VX-04a](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - form: broj rata (2-36), prva rata datum, razmak (1/2/3/6 mjeseci);
  - zbir rata = iznos fakture (zadnja nosi zaokruživanje);
  - status rate računa se iz uplata (plaćena/djelimično/dospijeva/kasni).
- **Verify:** `docker compose exec app php artisan test --filter=InvoiceInstallmentTest`
- **Status:** [ ]

### PX-C05 — InventoryItemResource (šifarnik)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** 001 T801
- **Fajlovi:** `app/Filament/Practice/Resources/InventoryItemResource.php`
- **Spec:** [spec.md — VX-10](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - polja: naziv, tip, aktivna supstanca, koncentracija, jedinica, batch_tracking, requires_prescription, controlled_schedule, min/max stock, cijene;
  - `LowStockWidget`, `ExpiryWidget`, `BatchRecallWidget` na dashboardu.
- **Verify:** `docker compose exec app php artisan test --filter=InventoryItemResourceTest`
- **Status:** [ ]

### PX-C06 — InventoryMovementResource (dnevnik — read-only + Create)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** 001 T802, PX-C05
- **Fajlovi:** `app/Filament/Practice/Resources/InventoryMovementResource.php`
- **Spec:** [spec.md — VX-10](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - lista: svi pokreti (prijem, izdavanje, primjena, otpis, korekcija, transfer, povrat);
  - Create samo za: `ReceiveAction`, `DispenseAction`, `WasteAction`, `CountAction`;
  - Edit/Delete onemogućen (trigger u bazi odbija).
- **Verify:** `docker compose exec app php artisan test --filter=InventoryMovementResourceTest`
- **Status:** [ ]

### PX-C07 — ReceiveAction i DispenseAction (sa doziranjem)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** PX-C06, 001 T803
- **Fajlovi:** `app/Filament/Practice/Resources/InventoryMovementResource/Actions/{Receive,Dispense}Action.php`, `app/Domain/Inventory/InventoryService.php`
- **Spec:** [spec.md — VX-10](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - `ReceiveAction`: batch, expiry, količina, cijena → ažurira stanje;
  - `DispenseAction`: životinja (za doziranje po kg), količina, reference encounter/appointment → ažurira stanje, provjerava dostupnost;
  - stanje nikad ispod nule (DB constraint + servis validacija).
- **Verify:** `docker compose exec app php artisan test --filter=InventoryDispenseTest`
- **Status:** [ ]

### PX-C08 — PurchaseOrderResource (nabavka)

- **Prioritet:** P1
- **Faza:** PX-C
- **Zavisi od:** 001 T804, PX-C05
- **Fajlovi:** `app/Filament/Practice/Resources/PurchaseOrderResource.php`, `app/Filament/Practice/Resources/SupplierResource.php`
- **Spec:** [spec.md — VX-10](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - dobavljači: naziv, kontakt, katalozi, cijene, vremenska roka;
  - purchase order: stavke, količine, očekivani datum, status (draft/sent/received/cancelled);
  - primka: `ReceiveAction` ažurira stanje, batch, expiry, cijenu.
- **Verify:** `docker compose exec app php artisan test --filter=PurchaseOrderTest`
- **Status:** [ ]

---

## PX-D — Javni booking, portal vlasnika

### PX-D01 — Javni profil ordinacije (Blade + Alpine)

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** 001 T1001, T1006
- **Fajlovi:** `resources/views/public/practice/{slug}.blade.php`, `app/Http/Controllers/Public/PracticeController.php`
- **Spec:** [spec.md — VX-05](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - prikaz: osnovni podaci, usluge sa cijenama, vrste, tim, slike, radno vrijeme, recenzije;
  - "Zakaži termin" gumb vodi na booking tok.
- **Verify:** `docker compose exec app php artisan test --filter=PublicPracticeProfileTest`
- **Status:** [ ]

### PX-D02 — Javni booking tok (usluga → datum → slot → OTP → potvrda)

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** 001 T601, T604, T1204, PX-D01
- **Fajlovi:** `resources/views/public/booking/*.blade.php`, `app/Http/Controllers/Public/BookingController.php`
- **Spec:** [spec.md — VX-05](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - koraci: usluga (sa tipom: consultation/vaccination/surgery/hospitalization/emergency) → datum (kalendar) → slot (agregirani) → OTP login/registracija → potvrda;
  - `direct` = confirmed, `indirect` = requested;
  - hitni kontakt (telefon) UVIJEK iznad forme (ustav §1, §6).
- **Verify:** `docker compose exec app php artisan test --filter=PublicBookingFlowTest`
- **Status:** [ ]

### PX-D03 — Portal vlasnika: autentikacija (OTP, Sanctum)

- **Prioritet:** P0
- **Faza:** PX-D
- **Zavisi od:** 001 T901
- **Fajlovi:** `routes/portal.php`, `app/Http/Controllers/Portal/AuthController.php`, `app/Domain/Identity/OwnerOtpService.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - registracija: email/telefon → OTP verifikacija;
  - poveza sa životinjama: poziv od ordinacije (token) ili pretraga po mikročipu/imenu;
  - MFA opcionalno za vlasnike.
- **Verify:** `docker compose exec app php artisan test --filter=PortalAuthTest`
- **Status:** [ ]

### PX-D04 — Portal dashboard: termini, životinje, vakcinacije, lijekovi

- **Prioritet:** P0
- **Faza:** PX-D
- **Zavisi od:** PX-D03
- **Fajlovi:** `resources/views/portal/dashboard.blade.php`, `app/Http/Controllers/Portal/DashboardController.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - termini: nadolazeći/prošli, otkaz (do roka), ICS download;
  - životinje: kartica sa osnovnim podacima, link na zdravstvenu karticu;
  - vakcinacije: lista sa rokovi, certifikat download;
  - lijekovi: aktivni, refill zahtjev, podsjetnici.
- **Verify:** `docker compose exec app php artisan test --filter=PortalDashboardTest`
- **Status:** [ ]

### PX-D05 — Zdravstvena kartica životinje (read-only u portalu)

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** PX-D04, 001 T905
- **Fajlovi:** `resources/views/portal/animal/{id}.blade.php`, `app/Http/Controllers/Portal/AnimalController.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - osnovni podaci: vrsta, rasa, spol, datum rođenja, mikročip, boja;
  - težina/BCS trend (graf);
  - vakcinacije sa certifikatima;
  - lijekovi (aktivni/prošli);
  - dijagnoze, alergije (samo one sa saglasnošću za portal);
  - dokumenti (ako ordinacija dozvoljava).
- **Verify:** `docker compose exec app php artisan test --filter=PortalAnimalRecordTest`
- **Status:** [ ]

### PX-D06 — Consent management u portalu (granularno)

- **Prioritet:** P0
- **Faza:** PX-D
- **Zavisi od:** 001 T904, PX-D03
- **Fajlovi:** `resources/views/portal/consent.blade.php`, `app/Http/Controllers/Portal/ConsentController.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - vlasnik vidi sve grant-eve: šta (klinički, vakcinacije, lijekovi, lab), kome, do kada;
  - opoziv u bilo kom trenutku (potvrda);
  - ordinacija ne vidi bez važećeg grant-a.
- **Verify:** `docker compose exec app php artisan test --filter=PortalConsentTest`
- **Status:** [ ]

### PX-D07 — Export podataka (GDPR)

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** 001 T905, PX-D06
- **Fajlovi:** `app/Http/Controllers/Portal/ExportController.php`, `app/Domain/Consent/PatientExportService.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - JSON (struktura) + PDF (čitljiv) + dokumenti (zip);
  - audit `patient_export` sa scope-om.
- **Verify:** `docker compose exec app php artisan test --filter=PortalExportTest`
- **Status:** [ ]

### PX-D08 — Starateljstvo (guardianship) u portalu

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** 001 T206, PX-D04
- **Fajlovi:** `app/Http/Controllers/Portal/GuardianshipController.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - staratelj vidi životinje za koje ima starateljstvo (valid_range);
  - istekao valid_range → automatski gubi pristup.
- **Verify:** `docker compose exec app php artisan test --filter=PortalGuardianshipTest`
- **Status:** [ ]

### PX-D09 — Refill zahtjev lijekova

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** PX-D04, 001 T405
- **Fajlovi:** `app/Http/Controllers/Portal/MedicationController.php`, `app/Filament/Practice/Resources/MedicationResource/Actions/RefillAction.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - vlasnik traži refill za aktivan lijek;
  - veterinarian vidi zahtjev u `MedicationResource` sa akcijom Approve/Reject;
  - odobren → nova recept / izdavanje iz inventara.
- **Verify:** `docker compose exec app php artisan test --filter=MedicationRefillTest`
- **Status:** [ ]

### PX-D10 — Podsjetnici u portalu (push/email/SMS)

- **Prioritet:** P1
- **Faza:** PX-D
- **Zavisi od:** PX-D04, 001 T808 (notifications)
- **Fajlovi:** `app/Console/Commands/PortalReminderCommand.php`, `config/portal.php`
- **Spec:** [spec.md — VX-06](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - termini: 24h i 2h prije;
  - vakcinacije: 7/3/1 dan (isti kao B10);
  - lijekovi: kad preostane 7 dana do kraja recepta;
  - vlasnik bira kanale (email/SMS/WhatsApp/push) u postavkama.
- **Verify:** `docker compose exec app php artisan test --filter=PortalReminderTest`
- **Status:** [ ]

---

## PX-E — Prevodivost panela

### PX-E01 — practice.php za 7 jezika

- **Prioritet:** P0
- **Faza:** PX-E
- **Zavisi od:** PX-A01, PX-A02, PX-B01
- **Fajlovi:** `lang/bs/practice.php`, `lang/sr/practice.php`, `lang/sr-Cyrl/practice.php`, `lang/hr/practice.php`, `lang/sl/practice.php`, `lang/mk/practice.php`, `lang/en/practice.php`
- **Spec:** [spec.md — VX-11](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - identičan skup ključeva u svih 7 jezika;
  - pokriva: navigacija, kalendar, termini, dashboard, SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija, naplata, inventar, postavke.
- **Verify:** `docker compose exec app php artisan test --filter=PracticeLocaleParityTest`
- **Status:** [ ]

### PX-E02 — portal.php za 7 jezika

- **Prioritet:** P0
- **Faza:** PX-E
- **Zavisi od:** PX-D03, PX-D04
- **Fajlovi:** `lang/bs/portal.php`, `lang/sr/portal.php`, `lang/sr-Cyrl/portal.php`, `lang/hr/portal.php`, `lang/sl/portal.php`, `lang/mk/portal.php`, `lang/en/portal.php`
- **Spec:** [spec.md — VX-11](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - identičan skup ključeva;
  - pokriva: dashboard, termini, životinje, vakcinacije, lijekovi, saglasnosti, export, postavke.
- **Verify:** `docker compose exec app php artisan test --filter=PortalLocaleParityTest`
- **Status:** [ ]

### PX-E03 — public.php za 7 jezika (javni web)

- **Prioritet:** P0
- **Faza:** PX-E
- **Zavisi od:** PX-D01, PX-D02
- **Fajlovi:** `lang/bs/public.php`, `lang/sr/public.php`, `lang/sr-Cyrl/public.php`, `lang/hr/public.php`, `lang/sl/public.php`, `lang/mk/public.php`, `lang/en/public.php`
- **Spec:** [spec.md — VX-11](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - identičan skup ključeva;
  - pokriva: javni profil, booking tok, hitna pomoć, direktorijum.
- **Verify:** `docker compose exec app php artisan test --filter=PublicLocaleParityTest`
- **Status:** [ ]

### PX-E04 — Filament labele kroz __() (nema hardcoded teksta)

- **Prioritet:** P0
- **Faza:** PX-E
- **Zavisi od:** PX-E01, PX-E02, PX-E03
- **Fajlovi:** `app/Filament/Practice/**/*.php`, `resources/views/filament/practice/**/*.blade.php`
- **Spec:** [spec.md — VX-11](../002-practice-experience/spec.md)
- **Model:** jak
- **Acceptance:**
  - grep test: `grep -r ">[^<]*[A-Za-zčćžšđČĆŽŠĐ][^<]*<" app/Filament/Practice/ resources/views/filament/practice/ | grep -v "__("` vraća 0 rezultata (dozvoljeno: varijable, ikone, brojevi);
  - svi labele, headings, kolone, akcije, notifikacije, placeholderi, prazna stanja kroz `__('practice.key')` ili `__('portal.key')` ili `__('public.key')`.
- **Verify:** `docker compose exec app php artisan test --filter=NoHardcodedTextTest`
- **Status:** [ ]

### PX-E05 — SetUiLocale middleware i Filament locale switching

- **Prioritet:** P0
- **Faza:** PX-E
- **Zavisi od:** PX-E01
- **Fajlovi:** `app/Http/Middleware/SetUiLocale.php`, `bootstrap/app.php` (middleware registration), `config/filament.php`
- **Spec:** [spec.md — VX-11](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - middleware postavlja `app()->setLocale()` na osnovu: korisnikova postavka → session → Accept-Language → fallback (bs);
  - Filament `Filament::serveLocale()` koristi istu logiku;
  - prebacivanje jezika u panelu (dropdown) mijenja tekst bez restarta (Livewire re-render).
- **Verify:** `docker compose exec app php artisan test --filter=LocaleSwitchingTest`
- **Status:** [ ]

### PX-E06 — Flutter l10n (app_*.arb za 7 jezika)

- **Prioritet:** P0
- **Faza:** PX-E
- **Zavisi od:** PX-F01 (mobile setup)
- **Fajlovi:** `mobile/lib/l10n/app_bs.arb`, `mobile/lib/l10n/app_sr.arb`, `mobile/lib/l10n/app_sr_Cyrl.arb`, `mobile/lib/l10n/app_hr.arb`, `mobile/lib/l10n/app_sl.arb`, `mobile/lib/l10n/app_mk.arb`, `mobile/lib/l10n/app_en.arb`, `mobile/l10n.yaml`
- **Spec:** [spec.md — VX-11](../002-practice-experience/spec.md)
- **Model:** jeftiniji
- **Acceptance:**
  - identičan skup ključeva u svim 7 `.arb` fajlovima;
  - `flutter gen-l10n` generiše `AppLocalizations` bez greške;
  - fallback locale: bs.
- **Verify:** `cd mobile && flutter gen-l10n && flutter analyze`
- **Status:** [ ]

---

## PX-F — Mobilna aplikacija vlasnika (Flutter)

### PX-F01 — Flutter projekt setup i tema

- **Prioritet:** P0
- **Faza:** PX-F
- **Zavisi od:** 001 T001 (mobile exists)
- **Fajlovi:** `mobile/pubspec.yaml`, `mobile/lib/main.dart`, `mobile/lib/theme/app_theme.dart`, `mobile/lib/theme/vet_tokens.dart`, `mobile/lib/widgets/vet_widgets.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - `flutter pub get` i `flutter run` rade;
  - tri taba: Ordinacije (Directory), Moj portal (Portal), Hitna pomoć (Emergency);
  - hitna pomoć tab UVIJEK crvena ikona, dostupna bez prijave;
  - tema: light/dark, Material 3, vet brand boje.
- **Verify:** `cd mobile && flutter analyze && flutter test`
- **Status:** [ ]

### PX-F02 — DirectoryScreen: pretraga po vrsti, usluzi, lokaciji

- **Prioritet:** P0
- **Faza:** PX-F
- **Zavisi od:** PX-F01, 001 T1005 (public API)
- **Fajlovi:** `mobile/lib/screens/directory_screen.dart`, `mobile/lib/api/veterinarian_api.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - filtri: vrsta životinje (dropdown sa ikonama), usluga, grad/koordinate, jezik, otvoreno sada;
  - lista: naziv, adresa, distanca, telefon, sljedeći slobodan termin, ocjena;
  - klik → PracticeDetailScreen.
- **Verify:** `cd mobile && flutter test test/directory_screen_test.dart`
- **Status:** [ ]

### PX-F03 — PracticeDetailScreen: profil, usluge, booking

- **Prioritet:** P0
- **Faza:** PX-F
- **Zavisi od:** PX-F02
- **Fajlovi:** `mobile/lib/screens/practice_detail_screen.dart`, `mobile/lib/screens/booking_flow/*.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jak
- **Acceptance:**
  - prikaz: usluge sa cijenama, vrste, tim, slike, radno vrijeme, recenzije;
  - booking tok: usluga → datum → slot → OTP login → potvrda;
  - hitni telefon UVIJEK vidljiv na vrhu.
- **Verify:** `cd mobile && flutter test test/booking_flow_test.dart`
- **Status:** [ ]

### PX-F04 — EmergencyScreen: hitna pomoć bez prijave

- **Prioritet:** P0
- **Faza:** PX-F
- **Zavisi od:** 001 T1204, PX-F01
- **Fajlovi:** `mobile/lib/screens/emergency_screen.dart`, `mobile/lib/api/veterinarian_api.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jak
- **Acceptance:**
  - UVIJEK dostupna (tab 3), crvena ikona;
  - `GET /public/emergency/nearby` → prikazuje dežurnu ordinaciju ili nacionalni broj;
  - telefon klikabilan (tel:), otvara dialer;
  - nema nikakvog login/booking koraka.
- **Verify:** `cd mobile && flutter test test/emergency_screen_test.dart`
- **Status:** [ ]

### PX-F05 — PortalScreen: termini, životinje, vakcinacije, lijekovi

- **Prioritet:** P0
- **Faza:** PX-F
- **Zavisi od:** PX-F01, PX-D03 (portal API)
- **Fajlovi:** `mobile/lib/screens/portal_screen.dart`, `mobile/lib/screens/animal_detail_screen.dart`, `mobile/lib/screens/vaccination_screen.dart`, `mobile/lib/screens/medication_screen.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - tabovi unutar portala: Termini, Životinje, Vakcinacije, Lijekovi, Saglasnosti, Postavke;
  - termini: nadolazeći/prošli, otkaz, ICS download, dodaj u kalendar;
  - životinje: lista, klik → AnimalDetailScreen (zdravstvena kartica, certifikati);
  - vakcinacije: lista sa rokovi, certifikat PDF download/share;
  - lijekovi: aktivni, refill zahtjev, podsjetnici.
- **Verify:** `cd mobile && flutter test test/portal_screen_test.dart`
- **Status:** [ ]

### PX-F06 — AnimalDetailScreen: zdravstvena kartica (read-only)

- **Prioritet:** P1
- **Faza:** PX-F
- **Zavisi od:** PX-F05
- **Fajlovi:** `mobile/lib/screens/animal_detail_screen.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - osnovni podaci, težina/BCS trend (fl_chart), vakcinacije, lijekovi, dijagnoze, alergije, dokumenti;
  - sve read-only; ordinacija kontroliše vidljivost preko consent.
- **Verify:** `cd mobile && flutter test test/animal_detail_test.dart`
- **Status:** [ ]

### PX-F07 — VaccinationScreen: certifikat PDF, QR, share

- **Prioritet:** P0
- **Faza:** PX-F
- **Zavisi od:** PX-F05, 001 T503 (certificate API)
- **Fajlovi:** `mobile/lib/screens/vaccination_screen.dart`, `mobile/lib/widgets/certificate_widget.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - lista vakcina sa statusom (uredno/zakasnilo);
  - certifikat: PDF generiranje (lokalno ili download), QR kod prikaz, share (system share sheet);
  - offline: certifikati keširani lokalno (Hive/SharedPreferences).
- **Verify:** `cd mobile && flutter test test/vaccination_screen_test.dart`
- **Status:** [ ]

### PX-F08 — MedicationScreen: lijekovi, refill, podsjetnici

- **Prioritet:** P1
- **Faza:** PX-F
- **Zavisi od:** PX-F05, PX-D09
- **Fajlovi:** `mobile/lib/screens/medication_screen.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - aktivni lijekovi: naziv, doza, učestalost, preostali dani, refill gumb;
  - refill zahtjev → šalje notifikaciju veterinarianu;
  - lokalni podsjetnici (flutter_local_notifications) za uzimanje lijekova.
- **Verify:** `cd mobile && flutter test test/medication_screen_test.dart`
- **Status:** [ ]

### PX-F09 — ConsentScreen: saglasnosti grant/revoke

- **Prioritet:** P1
- **Faza:** PX-F
- **Zavisi od:** PX-F05, PX-D06
- **Fajlovi:** `mobile/lib/screens/consent_screen.dart`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jak
- **Acceptance:**
  - lista grant-ova: šta, kome, do kada;
  - opoziv sa potvrdom;
  - real-time update (pull-to-refresh).
- **Verify:** `cd mobile && flutter test test/consent_screen_test.dart`
- **Status:** [ ]

### PX-F10 — Offline-first i push notifikacije

- **Prioritet:** P1
- **Faza:** PX-F
- **Zavisi od:** PX-F01, PX-F05, PX-F07, PX-F08
- **Fajlovi:** `mobile/lib/services/offline_sync.dart`, `mobile/lib/services/push_notifications.dart`, `mobile/android/app/src/main/AndroidManifest.xml`, `mobile/ios/Runner/Info.plist`
- **Spec:** [plan.md — PX-F](../002-practice-experience/plan.md)
- **Model:** jeftiniji
- **Acceptance:**
  - certifikati, termini, lijekovi, životinje keširani lokalno (Hive);
  - sync kad online: pull-to-refresh + background sync;
  - push notifikacije (FCM/APNs): podsjetnici termini, vakcinacije, lijekovi, refill odobren;
  - deep link: notifikacija otvara odgovarani ekran.
- **Verify:** `cd mobile && flutter test test/offline_sync_test.dart test/push_notifications_test.dart`
- **Status:** [ ]