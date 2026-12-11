# Spec 006: Grupacija, skladišta, statusi termina, kalendar, PDF (tender TD VMS, Aneks 3)

Status: implementirano u grani `feat/tender-groups-warehouses` (čeka pregled). Sve je preporuka za ljudski pregled, ne definitivan zaključak. Izvor zahtjeva: `TENDER-VETERINAR-ANALIZA-2026-12.md` (P0-1, P0-2, P0-3, P0-4, P0-7). Polja zvaničnih obrazaca (Aneks 3, 2.10) NISU dostavljena i ovdje se ne izmišljaju.

## Scenariji
- S1 Platform administrator kreira organizaciju tipa **centrala** i dodaje **apoteke** (do 5) i **ambulante** (do 20); šesta apoteka / dvadeset prva ambulanta se odbija.
- S2 Administrator centrale (`org_admin` ili `group_admin`) otvara **Pregled grupacije**: zbirni brojevi po jedinici (termini po statusu, aktivni veterinari, skladišta, serije kojima ističe rok). Kartoni, vlasnici i životinje jedinica ostaju nedostupni.
- S3 Organizacija ima više **skladišta** (centralno, apoteka, ambulantno). Korisnik uloge **centralno skladište** vidi samo zalihe (skladišta, artikli, prenos, izvještaj kretanja).
- S4 Prenos zalihe između skladišta iste organizacije: par kretanja (-/+) sa istim `transfer_ref`, serija i rok se prenose; istekla, povučena i karantinska serija se ne prenose.
- S5 Termin dobija statuse **probijen termin**, **opravdano otkazano**, **otkazano od strane veterinara**; prelazi su definisani; komanda automatski prebacuje prijavljene/termine u toku kojima je isteklo vrijeme u "probijen termin".
- S6 Osoblje vidi **kalendar** termina (dan / sedmica / mjesec), filter po veterinaru.
- S7 PDF **izvještaja o pregledu** (sažetak, usluge, aplicirana sredstva sa serijom, anamneza, procjena veterinara, nalazi; samo potpisani zapisi) i PDF **kretanja zalihe** (po skladištu/artiklu/periodu, utrošak po korisniku).

## Odluke
- **Grupacija = više tenanta** nad postojećim `organizations.parent_id` (ne jedan tenant sa lokacijama). RLS se NE mijenja. Centrala dobija samo agregate kroz uski `SystemContext` (REVIEWED u `SystemContextUsageTest`).
- Limiti 1/5/20 u `config/groups.php` (iz tendera). Provjera pod `FOR UPDATE` na redu centrale u istoj transakciji kao upis; direktan `save()` koji dira tip/roditelja prolazi istu provjeru (model `saving`/`deleting`).
- "Probijen termin" = termin `checked_in`/`in_progress` kojem je prošao `ends_at` (+ tolerancija). **Tumačenje je pretpostavka** (tender ne definiše pojam); potvrditi sa naručiocem. Nepojavljivanje ostaje ručno.
- `inventory_batches.warehouse_id` NULL = zadano skladište organizacije (stari redovi bez migracije podataka). `rooms` kolone u kretanjima ostaju samo za stare redove (deprecated).

## Pravila autorizacije
- `group.overview`: samo organizacija tipa centrala i uloga `org_admin`/`group_admin`; centrala mora biti TEKUĆI tenant.
- `warehouse.manage`, `warehouse.transfer`, `inventory.manage`: `org_admin`, `manager`, `central_warehouse`. `inventory.view` uključuje i `central_warehouse`.
- Middleware `RestrictWarehouseOnlyRole`: korisnik kojem je jedina uloga u organizaciji `central_warehouse` dobija 403 van stranica zaliha.
- `appointment.cancel_justified` (org_admin, manager, reception), `appointment.cancel_by_vet` (org_admin, manager, vet), `encounter.export` (klinički roli).
- Popravka: `User::hasRoleInOrganization` sa nizom uloga koristi `whereIn` (ranije `where` sa nizom).

## Model podataka (migracije `0070_01_01_00000{1,2,3}`)
`organizations.organization_type` (standalone|headquarters|pharmacy|clinic) + CHECK oblika; `warehouses` (FORCE RLS, kompozitni FK `(id, organization_id)`), `inventory_batches.warehouse_id`, `inventory_movements.source/destination_warehouse_id` + `transfer_ref`, jedinstvenost serije po skladištu; `appointments_status_check` proširen. Prefiks 0070 jer 0040-0043 zauzimaju druge grane.

## Audit
`organization.group_changed`, `group.overview_viewed`, `encounter.pdf_exported`, `inventory.movements_pdf_exported`, `access.denied_warehouse_role`; `Warehouse` i `Appointment` u `CHANGE_AUDITED` (nazivi polja + status, ne vrijednosti); outbox `stock.transferred`.

## Acceptance (testovi)
`tests/Feature/Groups/*`, `Inventory/WarehouseTransferTest`, `Inventory/CentralWarehouseRoleTest`, `Scheduling/AppointmentStatusesTest`, `Scheduling/StaffCalendarTest`, `Reporting/EncounterPdfTest`, `TenantIsolation/GroupWarehousePanelUnderRlsTest`, `TenantIsolationSuiteTest` (`warehouses` u `tenant-tables.php`), `SchemaDriftTest`.

## Otvoreno / NEPOTVRĐENO
- Prenos zalihe IZMEĐU organizacija grupacije (centralno skladište centrale -> apoteka kao zaseban tenant) nije izgrađen: traži otpremu/prijem sa potvrdom druge strane.
- Ograničenje 100 korisnika po grupaciji samo je u konfiguraciji (nije primijenjeno); uvid u historiju pacijenta između jedinica bez saglasnosti nije izgrađen (P0-1 dio).
- Navigacija panela i dalje prikazuje sve stavke ulozi centralno skladište (pristup se blokira sa 403, ne sakriva).
- Kontrolni/periodični pregled/kontinuirana njega kao statusi nisu dodani (nisu u ovom zadatku).
- Obrasci 1, 2, 6 i dodatni (P0-5) čekaju zvanične predloške.
