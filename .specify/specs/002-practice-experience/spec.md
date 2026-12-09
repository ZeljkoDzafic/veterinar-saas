# Specifikacija 002: Korisničko iskustvo ordinacije i vlasnika

Status: **aktivna** (otvorena 2026-12-06). Nastavak na [001-core-platform](../001-core-platform/spec.md):
001 je izgradila domenski sloj (booking, availability, consent, billing, trijaža, hospitalizacija, vakcinacija) i Filament CRUD nad kliničkim kartonom. Ova specifikacija pokriva ono što fali da bi ordinacija **svakodnevno radila u aplikaciji**, a vlasnik **sam zakazao i pratio** zdravlje svoje životinje.

Ova specifikacija ne mijenja nijedan ustavni princip ni ADR. Svako pravilo iz [`constitution.md`](../../memory/constitution.md) i [`AGENTS.md`](../../../AGENTS.md) važi bez izuzetka.

## Cilj

1. Recepcija i veterinarian vode cijeli dan iz jednog ekrana: kalendar, prijem vlasnika/životinja, tok termina.
2. Vlasnik na početnom ekranu vidi stanje ordinacije (danas, zahtjevi, no-show, prihod, hospitalizacija).
3. Ordinacija naplaćuje uslugu iz aplikacije (cjenovnik → faktura → uplata → fiskalizacija).
4. Vlasnik zakazuje online sa javnog profila ordinacije i u portalu vidi i upravlja terminima, vakcinacijama, lijekovima.
5. **Svaki tekst koji korisnik vidi je prevodiv** u svih 7 UI jezika (bs, sr, sr-Cyrl, hr, sl, mk, en).

## Šta je zatečeno (2026-12-06)

| Oblast | Stanje |
|---|---|
| Practice panel | Samo osnova (T005) — nema kliničkih resursa, kalendara, naplate |
| Termini | Model, policy i domenski servisi postoje (T601-T607); **nema UI-ja** |
| Tok termina | `requested/confirmed/cancelled/no_show` imaju servise; `checked_in/in_progress/completed` nemaju servis ni UI |
| Hospitalizacija | Model postoji (T701-T706); **nema UI-ja** (kennel board, progress notes) |
| Vakcinacija | Model postoji (T501-T504); **nema UI-ja** (unos, certifikat, batch tracking) |
| Naplata | `InvoiceService`, `PaymentService`, `PriceItemService`, fiskalizacija postoje (T803); **nema UI-ja** |
| Javni booking | `GET /public/slots` postoji; vlasnik nema tok "izaberi slot → potvrdi" |
| Portal vlasnika | Login (OTP) + jednostavan pregled (~95 linija Blade-a) |
| Prevodi | Javni web je preveden; **Practice panel ima zakucan bosanski tekst** |

## User stories

Svaka priča nosi šest obaveznih stavki iz Ustava §8 (scenario, autorizacija, model podataka, audit, acceptance test, plan migracije). Ako stavka kaže "bez migracije", to je eksplicitna odluka.

### VX-01 — Kalendar ordinacije (P0)

**Scenario.** Recepcija otvara Kalendar i vidi današnji dan: kolona po veterinarianu/prostoriji, termini kao blokovi u boji statusa, crvena linija "sada". Prebacuje na sedmični prikaz, mijenja lokaciju, filtrira jednog veterinara. Klik na prazno polje otvara "Novi termin" sa popunjenim danom, vremenom, lokacijom i veterinarianom. Klik na termin otvara njegov pregled sa akcijama.

- **Autorizacija:** `AppointmentPolicy::viewAny` (Permission::AppointmentManage + Purpose::Scheduling). Uloge bez te dozvole ne vide stavku menija ni stranicu.
- **Model podataka:** bez novih tabela; čita `appointments`, `location_opening_hours`, `provider_engagements`, `rooms`.
- **Audit:** čitanje `Appointment` auditira postojeći `SensitiveModelObserver` (agregirano po upitu).
- **Acceptance:**
  - kalendar prikazuje samo termine aktivne ordinacije (tenant A ne vidi termine tenanta B);
  - otkazani i no-show termini se ne crtaju kao zauzeće;
  - termin van radnog vremena proširuje prikazani prozor sati, nikad ne nestaje iz prikaza;
  - preklopljeni termini u istoj koloni dijele širinu, ne prekrivaju se;
  - kalendar nema nijednu akciju koja piše; sve izmjene idu kroz pregled termina.
- **Migracija:** nije potrebna.

### VX-02 — Termini i prijem vlasnika/životinje (P0)

**Scenario.** Lista termina sa tabovima *Danas / Zahtjevi / Nadolazeći / Prošli / Svi / Hospitalizacija*. Recepcija potvrđuje zahtjev (bira veterinara i tačan slobodan slot), odbija zahtjev, označava "Vlasnik stigao", veterinarian "Započni" pa "Završi". Otkazivanje traži razlog i nudi slot listi čekanja. "Novi termin" nudi **samo slotove koje `SlotFinder` smatra slobodnim** (uključujući surgery/hospitalization multi-resource).

- **Autorizacija:** `AppointmentPolicy` (`viewAny/view/create/update`); `view/update` nad terminom sa životinjom traže i odnos sa životinjom (AccessEvaluator).
- **Model podataka:** bez novih tabela. Novi domenski servis `AppointmentLifecycleService` (prelazi `confirmed → checked_in → in_progress → completed`).
- **Audit:** `appointment.status_changed` sa kontekstom `{from, to}` i ničim drugim (`triage_summary` nikad ne ulazi u audit kontekst, pravilo 7).
- **Acceptance:**
  - kreiranje ide kroz `BookingService::confirm()` (izvor `staff`), potvrda kroz `IndirectBookingService::confirm()`, otkaz kroz `CancellationService`, no-show kroz `NoShowService`. Nijedna akcija ne radi `$record->update()`;
  - slot koji je zauzet između prikaza i potvrde daje notifikaciju "termin je u međuvremenu zauzet", ne 500;
  - nedozvoljen prelaz (npr. `completed → in_progress`) baca `InvalidAppointmentTransitionException` i akcija nije vidljiva;
  - tenant A ne vidi i ne može mijenjati termin tenanta B (pojedinačan test);
  - nema Edit stranice za termin (slot se ne uređuje slobodno, Ustav §5).
- **Migracija:** nije potrebna.

### VX-03 — Dashboard ordinacije (P0)

**Scenario.** Početni ekran panela: kartice *Danas termina / Čeka potvrdu / Završeno danas / No-show (30 dana) / Hospitalizovano / Vakcinacije danas* sa mini-trendom, tabela "Današnji raspored" sa akcijama prijema, i lista "Zahtjevi koji čekaju" ako ih ima.

- **Autorizacija:** svaki widget provjerava `AppointmentPolicy::viewAny` u `canView()`.
- **Model podataka:** bez novih tabela.
- **Audit:** kroz postojeći read-audit.
- **Acceptance:** brojke se računaju samo za aktivnu ordinaciju; korisnik bez `AppointmentManage` ne vidi widgete.
- **Migracija:** nije potrebna.

### VX-04 — Naplata u ordinaciji (P1)

**Scenario.** Finansije održavaju cjenovnik (`price_items`), iz završenog termina ili procedure prave fakturu, evidentiraju uplatu (gotovina/kartica/transfer), faktura se fiskalizuje kroz `FiscalizationRouter`. Pregled neplaćenih faktura.

- **Autorizacija:** nove `InvoicePolicy`, `PaymentPolicy`, `PriceItemPolicy` (Permission za finansije iz `RolePermissionMap`, Purpose::Billing). **Model: jak** (policy).
- **Model podataka:** postojeće tabele `price_items`, `invoices`, `payments` (001, sekcija 09).
- **Audit:** `ChangeAuditObserver` za `PriceItem`; `invoice.issued`, `invoice.fiscalized`, `payment.recorded` iz servisa.
- **Acceptance:** faktura se ne mijenja nakon fiskalizacije; naziv stavke prema fiskalnom sistemu ide isključivo kroz `FiscalPayload` allowlist (nikad dijagnoza); tenant izolacija.
- **Migracija:** ako fali kolona, nova migracija + `db/schema.sql` u istom commitu (pravilo 12).

### VX-04a — Plan otplate na rate (P2)

**Scenario.** Vlasnik i ordinacija dogovore otplatu skupljeg liječenja (npr. kirurgija, kemoterapija) na rate. Finansije na izdatoj, neplaćenoj fakturi otvaraju „Plan otplate”, unose broj rata (2–36), datum prve rate i razmak (1, 2, 3 ili 6 mjeseci). Pregled fakture prikazuje raspored: rok, iznos, uplaćeno i status rate. Uplate se i dalje evidentiraju kroz „Evidentiraj uplatu” (VX-04).

- **Autorizacija:** `InvoicePolicy::update` (iste uloge kao naplata: owner_admin, finance). Recepcija i veterinarian ne vide akciju. **Model: jak** (finansijski dogovor).
- **Model podataka:** nova tabela `invoice_installments` (organization_id, invoice_id, sequence, due_on, amount), RLS `tenant_isolation`, UNIQUE (invoice_id, sequence). Rata **nema status u bazi**: status se računa iz završenih uplata, kaskadno po redoslijedu rata (plaćena / djelimično / dospijeva / kasni), pa se ne može razići sa uplatama.
- **Pravila:** rate pokrivaju cijeli iznos fakture; zadnja rata nosi ostatak zaokruživanja (zbir = ukupno, u centima). Novi plan zamjenjuje stari u jednoj transakciji. Plan je moguć samo za status `issued`/`overdue`. Svaki upit nosi eksplicitni `organization_id` fakture uz RLS.
- **Audit:** `invoice.installments_planned` (broj rata, prvi rok, razmak) i `invoice.installments_cleared`, Purpose::Billing, bez kliničkih podataka.
- **Acceptance:** zbir rata = iznos fakture; uplata 40 na 3×33,33 daje prvu ratu plaćenu i drugu djelimičnu (ili kasni poslije roka); ordinacija A ne može napraviti ni ukloniti plan na fakturi ordinacije B; plaćena faktura ne dobija plan.
- **Migracija:** `0001_01_01_000034_create_invoice_installments_table` + `db/schema.sql` u istom commitu (pravilo 12).

### VX-05 — Online zakazivanje vlasnika (P1)

**Scenario.** Na javnom profilu ordinacije vlasnik bira vrstu životinje → uslugu → dan → slobodan slot → prijava OTP-om (ako nije prijavljen) → potvrda. `direct` usluga postaje `confirmed`, `indirect` postaje `requested` i čeka recepciju (VX-02).

- **Autorizacija:** vlasnički guard (Sanctum/web); javni dio prije prijave vidi samo agregiranu slobodu (kao `GET /public/slots`). Hitni kontakt je iznad booking forme (pravilo 8). **Model: jak** (booking transakcija sa javnim izvorom).
- **Model podataka:** bez novih tabela; `appointments.source = 'public_web'`.
- **Audit:** `AppointmentRequested`/`AppointmentConfirmed` događaji.
- **Acceptance:** istekla licenca blokira javni booking (`LicenseBookingGuard`); rate limit na booking endpoint; dupli klik ne pravi dva termina.
- **Migracija:** nije potrebna.

### VX-06 — Portal vlasnika: moji termini, životinje, vakcinacije, lijekovi (P1)

**Scenario.** Vlasnik vidi nadolazeće i prošle termine, otkazuje termin do roka koji ordinacija postavi, dodaje termin u kalendar telefona (ICS), vidi životinje sa zdravstvenim karticama, vakcinacije sa digitalnim certifikatima, aktivne lijekove sa podsjetnicima za refill, saglasnosti i preuzima export.

- **Autorizacija:** samo vlastiti termini i termini životinja koje posjeduje/starateljstvu (`GuardianshipPolicy`).
- **Model podataka:** rok otkazivanja; ako ne postoji kolona → nova migracija (odluka u plan.md).
- **Audit:** otkaz od strane vlasnika = `AppointmentCancelled` sa razlogom `owner_portal`.
- **Acceptance:** vlasnik ne vidi termin druge osobe/životinje; otkaz poslije roka je odbijen sa porukom; digitalni certifikat se preuzima kao PDF.
- **Migracija:** moguća (rok otkazivanja po ordinaciji).

### VX-07 — Unos vakcinacije i generisanje certifikata (P0)

**Scenario.** Veterinarian/tehničar otvara životinju, bira "Nova vakcina", unosi: vakcina (iz kataloga), batch, rok trajanja, aplikacijski put, mjesto. Sistem automatski izračunava `next_due_date` na osnovu protokola po vrsti. Generiše PDF certifikat sa QR kodom. Vlasnik dobija obavještenje (email/SMS/WhatsApp) sa linkom na certifikat.

- **Autorizacija:** `VaccinationPolicy::create` (veterinarian, vet_technician, owner_admin). **Model: jak** (klinički podatak).
- **Model podataka:** postojeća tabela `vaccinations` (T501).
- **Audit:** `vaccination.recorded` sa kontekstom `{vaccine_name, batch, next_due_date}`, Purpose::Clinical.
- **Acceptance:** batch recall upit radi; certifikat se generiše i verifikuje javno; podsjetnici se šalju 7/3/1 dan prije roka.
- **Migracija:** nije potrebna.

### VX-08 — Hospitalizacija: kennel board i progress notes (P1)

**Scenario.** Veterinarian/tehničar vidi kennel board: svaki kenel sa životinjom, statusom, zaduženim osobljem. Klik na životinju otvara progress notes: unos vitalnih parametara (sa validacijom po vrsti), lijekova (doziranje po kg, CRI kalkulator), fluidoterapije. Alerti za trending (temperatura, BP, urine output) i due lijekovi. Discharge summary generiše preporuke i kontrolni termin.

- **Autorizacija:** `HospitalizationPolicy` (veterinarian, vet_technician, owner_admin). **Model: jak** (klinički podatak, lijekovi).
- **Model podataka:** postojeće tabele `hospitalization_records`, `hospitalization_progress_notes` (T701-T706).
- **Audit:** `hospitalization.progress_recorded`, `hospitalization.discharged`, Purpose::Clinical.
- **Acceptance:** validacija vitalnih parametara po vrsti radi; CRI kalkulator ispravan; discharge summary generiše PDF za vlasnika.
- **Migracija:** nije potrebna.

### VX-09 — Anestezija i kirurgija unos (P0)

**Scenario.** Veterinarian unosi anestezijski protokol (ASA, premedikacija, indukcija, održavanje, analgezija, fluidoterapija, monitoring intervali) i kirurški zapis (procedura, tehnička, komplikacije). Oba su potpisana, verzionisana, nepromjenjiva.

- **Autorizacija:** `AnesthesiaRecordPolicy`, `SurgeryRecordPolicy` (veterinarian, surgeon, anesthesiologist). **Model: jak** (klinički podatak, medicinsko-pravna zaštita).
- **Model podataka:** postojeće tabele `anesthesia_records`, `surgery_records` (T403, T404).
- **Audit:** `anesthesia.recorded`, `surgery.recorded`, Purpose::Clinical.
- **Acceptance:** potpisani zapisi se ne mogu mijenjati (nova verzija); ASA status validiran; monitoring intervali struktuirani.
- **Migracija:** nije potrebna.

### VX-10 — Inventar i lijekovi (P1)

**Scenario.** Tehničar/recepcija vodi artikle (lijekovi, vakcine, potrošni materijal, kontrolisane supstance), evidentira prijem (batch, expiry, cijenu), izdavanje/primjenu (sa doziranjem po kg), otpis, popis. Lista pokazuje nisku zalihu, istečeće rokove, batch recall. "Lista za narudžbu" daje CSV za dobavljače.

- **Autorizacija:** pregled i kretanja: owner_admin, veterinarian, vet_technician, recepcija, finance; šifarnik: owner_admin, vet_technician, recepcija (`InventoryItemPolicy`). Inventar nije klinički podatak.
- **Model podataka:** `inventory_items`, `inventory_movements` (T801-T804). RLS na obje. Trigger odbija UPDATE/DELETE.
- **Pravila:** stanje mijenja samo `InventoryService`, u transakciji sa zaključavanjem artikla; stanje nikad ispod nule; greška se ispravlja popisom (korekcija), ne izmjenom dnevnika.
- **Acceptance:** prijem/primjena/otpis/popis daju tačno stanje i red u dnevniku; izmjena dnevnika pada u bazi; primjena veća od stanja se odbija; lista za narudžbu predlaže do 2× minimum; doziranje po kg radi.
- **Migracija:** `0001_01_01_000037_create_inventory_tables` + `db/schema.sql` u istom commitu (pravilo 12).

### VX-11 — Prevodivost Practice panela (P0)

**Scenario.** Osoblje koje je izabralo hrvatski, slovenački, makedonski, srpski (ćirilica) ili engleski vidi CIJELI panel na tom jeziku: navigaciju, naslove, kolone, akcije, notifikacije, prazna stanja, kalendar, dashboard, kliničke forme (SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija).

- **Autorizacija:** nije relevantna.
- **Model podataka:** bez tabela; novi fajl `lang/<locale>/practice.php` u svih 7 jezika.
- **Audit:** nije relevantan.
- **Acceptance:**
  - `lang/*/practice.php` ima identičan skup ključeva u svih 7 jezika (test pariteta, isti obrazac kao `UiLocaleTest`);
  - nijedan novi PHP/Blade fajl u `app/Filament/Practice/**` i `resources/views/filament/practice/**` nema zakucan korisnički tekst (provjera grep-om u testu);
  - prebacivanje jezika u panelu mijenja tekst bez restarta (labele se računaju po requestu, ne pri boot-u).
- **Migracija:** nije potrebna.

## Van opsega ove specifikacije

- Drag-and-drop pomjeranje termina u kalendaru (traži "reschedule" servis koji atomski otkazuje i rezerviše; poseban ADR prije implementacije).
- Kalendar po prostoriji (resursu) kao treća dimenzija prikaza: planirano poslije VX-01, isti obrazac.
- Mobilna aplikacija za osoblje (ADR-0018 ostaje na PWA instalaciji panela).
- AI-assisted SOAP scribing (poseban ADR, P4).
- DICOM viewer za radiologiju (P4).