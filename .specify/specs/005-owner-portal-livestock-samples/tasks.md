# Tasks 005 — Vlasnički portal: stoka, uzorci, podsjetnici, push

- [x] OP-01 Migracija 0033: `herd_animals`, `herd_health_events`, `reproductive_events`, `lab_samples`, `owner_devices`, FORCE RLS po ordinaciji + vlasničke SELECT politike; `db/schema.sql`, `tenant-tables.php`
- [x] OP-02 Modeli + audit (CHANGE_AUDITED, READ_AUDITED za uzorke)
- [x] OP-03 `WithdrawalStatus` (prikaz karence, `active`, `days_left`) + `/portal/withdrawals` sa disclaimerom
- [x] OP-04 `LabSample` tok: oslobađanje vlasniku, `LabSampleNotifier` (u-aplikaciji obavještenje + outbox + push iza flaga, tačno jednom)
- [x] OP-05 Portal API: farme, grla, događaji stada, reprodukcija, uzorci, termini, težina, dehelmintizacije, dokumenti, podsjetnici, obavještenja, uređaji; `openapi.yaml` + `resources/api/openapi.yaml`
- [x] OP-06 Filament: `LabSampleResource`, relation manageri grla / zdravstvenih / reproduktivnih događaja na gazdinstvu
- [x] OP-07 Lang paketi `owner_portal.php` (sr zadani, en, bs, hr, sr-Cyrl)
- [x] OP-08 Testovi: izolacija vlasnik A/B, veterinarska strana
- [~] OP-09 Stvarni push provajder (FCM/APNs) iza `PushSender`: FCM kod GOTOV (`app/Domain/Push/FcmPushSender.php`, `PushNotifierTest`); [razvrstano: treća strana] Firebase projekat, ključ servisnog naloga, DPA/DPIA; APNs nije građen
- [x] OP-10 (ZASTARJELA OZNAKA: web portal je spec 007 `routes/portal-web.php`; Flutter ekrani `mobile/lib/screens/portal/*`) Web portal (Blade/PWA) i Flutter ekrani za nove rute, u dizajn pravcu Moj Veterinar (topla zelena/pješčana, zaobljeno)
- [x] OP-11 (faza 8: `AnimalAttachmentService::attachLabResult`, akcija `attachPdf`, privatan do oslobađanja, `tests/Feature/Documents/AnimalAttachmentsTest.php`) Upload PDF nalaza direktno iz uzorka (sada postojeći dokument tipa `lab_result`)
- [x] OP-12 Zakazivanje termina iz portala za postojeće klijente (spec 006, `OwnerBookingService`)
- [x] OP-13 (faza 8: `LivestockAttentionWidget`, `StaffLivestockOverview`, `tests/Feature/Filament/LivestockAttentionTest.php`; filter po stanju uzorka postoji u `LabSampleResource`; [razvrstano: odluka] podsjetnici osoblju e-poštom, ko i koliko često) Pregled karenci i uzoraka u ordinaciji (dashboard/filteri) i podsjetnici osoblju
