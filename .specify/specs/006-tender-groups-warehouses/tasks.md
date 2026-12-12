# Tasks 006 — Grupacija, skladišta, statusi, kalendar, PDF

- [x] TG-01 Migracija 0070_01: tip organizacije + CHECK; `OrganizationGroupService` (limiti 5/20 pod lockom), model guard, Filament forma (platform)
- [x] TG-02 `GroupOverviewService` + stranica Pregled grupacije (agregati, SystemContext REVIEWED), uloga `group_admin`
- [x] TG-03 Migracija 0070_02: `warehouses` (FORCE RLS), serije/kretanja po skladištu; `WarehouseStockService` (prenos, idempotentnost), `WarehouseResource`, stranica prenosa
- [x] TG-04 Uloga `central_warehouse` + middleware ograničenja na zalihe
- [x] TG-05 Migracija 0070_03 + `AppointmentStatuses`, akcije otkazivanja, komanda `appointments:mark-slot-exceeded`, statistika, metrike u `MetricCatalog`
- [x] TG-06 `StaffCalendar` + stranica kalendara (dan/sedmica/mjesec)
- [x] TG-07 PDF izvještaj pregleda i PDF kretanja zalihe (`pdf.encounter-report`, `pdf.stock-movements`)
- [x] TG-08 Lang (sr zadani, bs, hr, en, sr-Cyrl), `db/schema.sql`, `tenant-tables.php`, audit, testovi
- [x] TG-09 Prenos zalihe između organizacija grupacije (otprema + potvrda prijema)
- [x] TG-10 Primjena limita 100 korisnika; sakrivanje navigacije za `central_warehouse`
- [ ] TG-11 Potvrda definicije "probijen termin" i dodatnih statusa (kontrolni, periodični, kontinuirana njega) sa naručiocem
