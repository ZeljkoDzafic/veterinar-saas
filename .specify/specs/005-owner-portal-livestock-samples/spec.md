# Spec 005: Vlasnički portal — stoka, karence, uzorci/lab, podsjetnici, push

Status: implementirano u grani `feat/owner-portal-livestock-samples` (čeka pregled). Sav izlaz i pravila su preporuka za ljudski pregled, ne definitivan zaključak. Nadograđuje ADR-0016 (token pripada redu `owners`, owner-scoped RLS) i VS-008 (farme, karenca); obrazac preuzet iz patient portala u dental-saas (portal API, push uređaji, dokumenti).

## Korisnici
1. **Poljoprivrednik / stočar** — vidi gazdinstva, stada, grla (ušna markica), zdravstvene događaje stada (vakcinacije, tretmani, dehelmintizacija, pregledi sa izvještajem o posjeti), reproduktivne događaje (osjemenjivanje, očekivano teljenje), **karencu** sa datumom isteka i upozorenjem, podsjetnike.
2. **Građanin sa kućnim ljubimcima** — kartica ljubimca, vakcinacije (raspored sa `next_due_at`), dehelmintizacije, težina, termini, lijekovi/uputstva, dokumenti.
3. **Oba** — **uzorci/lab**: vrsta, datum uzimanja, ko je uzeo, šta se testira, status (primljen / u obradi / poslat laboratoriju / gotov / otkazan), vanjski laboratorij, rezultati sa referentnim vrijednostima i oznakom, PDF nalaz (dokument), napomena veterinara, obavještenje kad je nalaz spreman.

## Scenariji
- S1 Vlasnik se prijavi OTP-om (postojeće), otvori `/portal/farms`, vidi samo svoja gazdinstva i grla.
- S2 Veterinar potvrdi karencu (postojeća Filament akcija na gazdinstvu); vlasnik u `/portal/withdrawals` vidi meso/mlijeko/jaja sa datumom isteka, `active` i `days_left`; `?active=1` vraća samo aktivne.
- S3 Veterinar unese uzorak (Filament `LabSampleResource`), mijenja status, unese rezultate i napomenu, a tek uključivanjem **"Vidljivo vlasniku"** (`released_to_owner`) vlasnik uzorak vidi. Kad je status `completed` i uzorak oslobođen, vlasnik dobija obavještenje tačno jednom (u aplikaciji; push ako je uključen).
- S4 Podsjetnici (`/portal/reminders`): vakcinacije i dehelmintizacije ljubimaca, rokovi stada (`next_due_at`), očekivana teljenja; `overdue` oznaka.
- S5 Vlasnik A nikad ne vidi podatke vlasnika B (isti ni drugi tenant).

## Pravila autorizacije
- Vlasnik: samo SELECT vlastitih redova (RLS migracija 0033, aditivne `*_owner_select` politike nad `app_current_owner_id()`): `farms.owner_id`, ostalo preko vlastitih gazdinstava; `lab_samples` samo `released_to_owner AND owner_id = own`; `herd_health_events`/`reproductive_events` samo `owner_visible`; `documents` samo `visibility='owner' AND status='ready' AND owner_id = own`.
- Vlasnik smije pisati samo: vlastite `owner_devices` (INSERT/UPDATE/DELETE) i `read_at` na vlastitim `notifications`. Nijedna politika ne daje pisanje nad stadom, uzorcima ni karencama.
- Veterinar (osoblje): sve nove tabele su tenant tabele sa FORCE RLS i `organization_id` politikom (USING + WITH CHECK), kao ostale.
- Karencu **upisuje i potvrđuje veterinar** (`WithdrawalService`); sistem samo prikazuje i poredi sa trenutkom. Očekivano teljenje upisuje veterinar, sistem ga ne računa. Prikaz je pomoć, ne pravni savjet (poruka u odgovoru `disclaimer`). Rezultati su informativni, ne dijagnoza.
- Consent/flag: uzorak je skriven dok ga veterinar ne oslobodi; događaji imaju `owner_visible`; push samo uz `PUSH_ENABLED` i ako vlasnik nije isključio `preferences.notify_push`. Obavještenje o nalazu je servisna poruka, ne marketing (marketing pristanak ostaje zaseban, `marketing_consents`).

## Model podataka (migracija `0033_01_01_000030`)
`herd_animals` (grla: `ear_tag` jedinstven po ordinaciji, vrsta, pol, datum rođenja, lokacija, status), `herd_health_events` (vrsta, naslov, preparat, `performed_at`, `next_due_at`, `performed_by_name` snimak, veza na `withdrawal_confirmations`, izvještaj u `notes`), `reproductive_events`, `lab_samples` (+ `released_to_owner`, `released_at`, `owner_notified_at`, `results` JSON `{name,value,unit,ref_low,ref_high,flag}`, `result_document_id`), `owner_devices` (push token šifrovan, `token_hash`). Dodatne vlasničke SELECT politike nad `farms`, `farm_herds`, `withdrawal_confirmations`, `deworming`, `vital_signs`, `documents`, `notifications`. Snimak imena (`collected_by_name`, `performed_by_name`) jer vlasnik ne čita `users`. Pravilo "uzorak ima predmet" čuva model (ne CHECK, jer generisani izolacijski test ne poznaje posebne CHECK-ove).

## API (Sanctum, `auth:portal` + `portal.owner`, u `openapi.yaml`)
`GET /portal/farms`, `/farms/{id}/animals|health-events|reproductive-events`, `/withdrawals`, `/samples`, `/samples/{id}`, `/appointments`, `/animals/{id}/weights`, `/dewormings`, `/documents`, `/documents/{id}/download`, `/reminders`, `/notifications`, `POST /notifications/{id}/read`, `POST|DELETE /devices` (404 dok je `PUSH_ENABLED` isključen). Postojeći: `/animals`, `/vaccinations`, `/medications`, `/lab-results`, `/records/*`, saglasnosti.

## Audit događaji
Promjene (nazivi polja, ne vrijednosti): `lab_samples|herd_animals|herd_health_events|reproductive_events|farms|withdrawal_confirmations .created/.updated/.deleted` (ChangeAuditObserver); čitanje uzorka u osoblju (ReadAudit). Vlasnik: `portal.sample_read`, `portal.herd_health_read`, `portal.withdrawals_read`, `portal.document_downloaded`, `portal.push_device_registered` (bez tokena). Outbox: `lab_sample.result_ready` (samo identifikatori).

## Acceptance (testovi)
`tests/Feature/Portal/OwnerPortalLivestockSamplesTest.php` (izolacija A/B, neoslobođen uzorak, rezultati tek za `completed`, obavještenje tačno jednom, push opt-out, dokumenti, podsjetnici, pisanje zabranjeno), `tests/Feature/Filament/LabSampleResourceTest.php` (veterinarska strana, izolacija liste), RLS inventar i `TenantIsolationSuiteTest` (nove tabele u `tenant-tables.php`), `SchemaDriftTest`, `OpenApiContractTest`.

## Plan migracije
Aditivno: nove tabele i politike, bez izmjene postojećih podataka. `db/schema.sql` regenerisan (`scripts/dump-schema.sh`, pg_dump 17). `down()` uklanja politike i tabele. Konfiguracija: `PUSH_ENABLED` (podrazumijevano `false`).

## Otvoreno / NEPOTVRĐENO
- Stvarno slanje push poruka: postoji samo interfejs `PushSender` i `NullPushSender`; provajder (FCM/APNs) nije povezan.
- Web portal (Blade) i mobilna aplikacija ne koriste nove rute; samo API je gotov.
- Zakazivanje termina iz portala za postojeće klijente ostaje otvoreno (ADR-0016); `/portal/appointments` je samo pregled.
- Pravna ocjena karence, retencije i pristupa nalazima je nepotvrđena; katalog pravila karence mora potvrditi veterinar/regulator.
- Uvoz PDF nalaza kroz Filament koristi postojeće `documents` (tip `lab_result`, vidljivost `owner`); upload tok dokumenata nije mijenjan.
