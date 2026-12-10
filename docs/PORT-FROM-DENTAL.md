# Prenos iz dental-saas u Moj Veterinar

> Ovo je preporuka za ljudski pregled, ne definitivan zaključak. Izvor je `dental-saas` (`main`, 10. 12. 2026., samo čitanje). Pravne i regulatorne tvrdnje (rokovi čuvanja, roditelj/vlasnik, statutorni obrasci) su NEPOTVRĐENE i traže provjeru stručnjaka po državi.

Domenski prijevod: pacijent = životinja, klijent = vlasnik (`owners`), stomatolog = veterinar, ordinacija = ambulanta (`organizations`), karton = `clinical_records`/`encounters`.

Napomena o razlici stacka: dental je Laravel 12 / Filament 4 sa UUID ključevima i GUC-om `dentalhub.organization_id`; Moj Veterinar je Laravel 11 / Filament 3.3 sa bigint ključevima i GUC-om `app.current_organization_id`. Zato se kod ne kopira doslovno nego se prepisuje na stvarni model. U vet-saasu je vlasnik red u `owners` PO ambulanti (`owners.organization_id`), a ne globalni identitet; to oblikuje brisanje i izvoz (rade preko svih ambulanti po e-mail adresi).

Statusi: **postoji** (već u vet-saasu), **prenosim** (ova grana), **gotovo** (preneseno i testirano u ovoj grani), **ne primjenjivo**, **čeka sigurnosnu granu** (`feature/security-p0`), **odgođeno** (nije u ovoj grani, razlog naveden).

| # | Dental funkcija | Status u vet-saasu | Razlog / napomena |
|---|---|---|---|
| 1 | Brisanje pacijentskog naloga (`PatientAccountDeletionService`, PX-31) | prenosim (prilagođeno: grace period, anonimizacija, javni zahtjev) | Dental briše odmah, autentifikovano; vet traži javni tok sa istim odgovorom za svaku adresu i jednokratnim potpisanim linkom. Zadržava se minimalan zapis (ID, ambulanta, datumi); klinički zapis ambulante ostaje (obaveza čuvanja NEPOTVRĐENA). |
| 2 | Izvoz podataka pacijenta (`PatientExportService`) | prenosim | Izvoz JSON-a vlasnika i njegovih životinja kroz sve ambulante gdje postoji vlasnik sa tom adresom. |
| 3 | Marketinški pristanak (`MarketingConsent`, PX-32) | prenosim | Zasebna tabela, opoziv, verzija teksta, audit. Namjene: `birthday_greeting`, `recall`. |
| 4 | Rođendanske čestitke (`BirthdayGreetingService`, PX-13) | prenosim | Rođendan životinje ili vlasnika (vlasnik nema datum rođenja u šemi, pa samo životinja; vidi napomenu u tasks). Samo uz pristanak, bez kliničkog sadržaja. |
| 5 | Recall pozivi (`RecallInviteService`, PX-20/32) | prenosim | Kontrola i revakcinacija; samo uz pristanak. Postojeći `vaccination:reminders` ostaje servisna poruka (odluka o pravnoj kvalifikaciji NEPOTVRĐENA). |
| 6 | Dijeljenje kartona uz saglasnost (`ConsentGrantService`) | postoji skelet (`consents`, `data_sharing_requests`); prenosim servis | Servis `ConsentGrantService` sa istekom, opozivom i auditom; čitanje tuđeg kartona vezano za tenant sloj pa čeka sigurnosnu granu (vidi ispod). |
| 7 | API ključevi po ordinaciji (`ApiKeyService`, PX-43) | prenosim servis + model + test; povezivanje middleware-a čeka | Hash ključa, scope, istek, rotacija, audit bez tajne, rate limit. `auth` ruta se sudara sa sigurnosnom granom (TODO u tasks.md). |
| 8 | OpenAPI ugovor + `/api-docs` + test "ruta mora biti u ugovoru" | prenosim | Vet ima `.specify/specs/001-core-platform/contracts/openapi.yaml`; ugovor za javni sloj + test sinhronizacije. |
| 9 | Retention review/report (`documents:retention-report`, admin pregled) | prenosim | Dry-run, nikad ne briše; rokovi po državi NEPOTVRĐENI. |
| 10 | Okvir za statutorne izvještaje (`Reporting/Statutory`) | prenosim okvir | Bez izmišljenih obrazaca; sve NEPOTVRĐENO. Dental nosi ZZJZ placeholder, vet nema potvrđen obrazac. |
| 11 | Javni imenik sa geo pretragom | postoji (`DirectoryController`, `emergency/nearby`) | Uporedba sa dentalom u sekciji "Imenik i hitna pomoć" ispod. |
| 12 | Hitna pomoć i dežurstva (`EmergencyRouter`, `DutyShiftService`) | postoji (`emergency_duty_shifts`, `EmergencyRoutingService`) | Sigurnosna ispravka hitnog toka je u sigurnosnoj grani; ne diram. |
| 13 | Odontogram, FDI zubi, plan liječenja po zubima | ne primjenjivo | Stomatološki domen. Tjelesna šema životinje nije prioritet; odgođeno. |
| 14 | MKB-10 dental šifrarnik | ne primjenjivo | Stomatološki. |
| 15 | Staranje (`GuardianshipService`) nad maloljetnim pacijentom | ne primjenjivo | Vet ima `owner_animal` (više vlasnika). |
| 16 | Laboratorijski nalozi sa zubnom laboratorijom (`LabOrderService`) | ne primjenjivo | Vet ima `lab_results`; narudžba eksternoj laboratoriji bi bila nova funkcija, odgođeno. |
| 17 | DICOM/CBCT okvir (ADR-0022) | odgođeno | Radiologija u veterini moguća; regulatorno nepotvrđeno, nema zahtjeva. |
| 18 | AI nacrt bilješke (PX-40, ADR-0021) | odgođeno | Vet spec 003 ima VS-010 (P3); ovisi o audit servisu iz sigurnosne grane. |
| 19 | TOTP drugi faktor osoblja (PX-34, ADR-0020) | čeka sigurnosnu granu | MFA je u njenom opsegu. |
| 20 | Audit servis (`Support/Audit`), `AuditRequest` | čeka sigurnosnu granu | Moje funkcije upisuju kroz tanak `PrivacyAudit` upis u postojeću `audit_logs` (zamjenjiv). |
| 21 | Tenant razrješavanje (`ResolveTenant`, `RequireTenant`), RLS varijabla | čeka sigurnosnu granu | Koristim postojeći GUC `app.current_organization_id` kroz vlastiti `OrganizationRunner`. |
| 22 | OTP heširanje pacijentskog logina (`PatientOtpService`) | čeka sigurnosnu granu | Vlasnički portal OTP je u njenom opsegu. |
| 23 | Kaskada kanala (Viber/Telegram/SMS/WhatsApp), opt-in tokeni, delivery receipts | postoji djelimično (`notifications.cascade`, webhookovi); odgođeno | Webhook potpisi su u sigurnosnoj grani; marketing koristi postojeće kanale kroz mail/`notifications`. |
| 24 | ICS kalendarski feed (`ProviderCalendarFeedController`) | odgođeno | Vet P2; nije u 1-7. |
| 25 | Waiting room board, post-visit poruke, obavijesti pacijentima (`PracticeNoticeService`) | odgođeno | Korisno, ali nije u prioritetima. |
| 26 | Rate-limited javne stranice, `SecurityHeaders` middleware | prenosim (sekcija 9) | Mali, nezavisan od tenant sloja. |
| 27 | Planovi, cijene (`config/pricing.php`), `EntitlementService` | odgođeno | Vet D-01; poslovna odluka. |
| 28 | Fiskalizacija (adapteri po jurisdikciji) | postoji (`FiscalizationService`, `FbiAdapter`) | Vet ima svoj sloj; ne dirati. |
| 29 | `deploy:check` | postoji | Vet ima `DeployChecker`. Dodajem provjeru novih komandi samo ako stignem. |
| 30 | Android hardening, Flutter CI, Play listing/checklist (PR #27) | prenosim ako stignem (sekcija 8) | Nezavisno od backenda. |
| 31 | Uvoz pilot pacijenata (`PilotImportPatients`) | odgođeno | Korisno za pilot; vet ima drugačiju šemu. |
| 32 | Pravni dokumenti (`docs/legal`), `BREACH-RESPONSE.md`, `LAUNCH-CHECKLIST.md` | odgođeno | Pravni tekstovi traže advokata; runbook je kandidat za prenos. |

## Imenik i hitna pomoć (stavka 7)

Postoji u vet-saasu: javna pretraga (`/api/public/practices`) sa geo upitom (`earth_distance`), profil, usluge, `/emergency/nearby` sa `has_duty_shift`, tabela `emergency_duty_shifts`. Dental ima dodatno: keširanje pretrage, filtere jezika i radnog vremena, korake radijusa 10/25/50/100 sa garantovano nepraznim odgovorom, gradove kao alternativu GPS-u.

Dopunjeno u ovoj grani (PD-07): validacija ulaza (`per_page` je bio neograničen), escape LIKE džokera, `radius_km` po ugovoru, filter `emergency` = dežurna sada (i noćne smjene), `on_duty_now`, `no-store`, test da koordinate ne idu u log/queue.

Ostaje (sigurnosna grana ili kasnije): hitno rutiranje i token statusa (A-05), koraci radijusa i fallback na nacionalni broj u `/emergency/nearby`, filter `open_now` i jezika, zona po ambulanti (šema nema). Rizik: pod aktivnim RLS-om javni upiti nad `organizations`/`directory_listings` ne vide ništa bez javne politike. Riješeno u fazi 3 (A-15): javne rute rade kroz pregledani `SystemContext` (`SystemContextUsageTest`), testirano pod `veterinar_app`; koordinate idu samo u POST tijelu (A-12).

## Ažuriranje (faza 3, `feature/phase3`)

Sa radnim portalom (A-10) zatvoreni su ostaci porta koji su čekali auth: pristanak za marketing kroz portal (PD-02) i portal endpoint za davanje/opoziv dijeljenja kartona (PD-03 b). `OrganizationRunner` koristi `SystemContext` (PD-09). Ostaje: Policy primaoca i RLS politika "primalac vidi saglasnosti upućene sebi" (PD-03 a, c), UI.

## Šta ova grana namjerno ne dira

Tenant middleware, RLS politike i uloge, audit servis, auth/MFA, hitni tok (token umjesto ID-a, bez koordinata), OTP heširanje, `platform_admin`, webhook potpisi. Sve su u `feature/security-p0`.
