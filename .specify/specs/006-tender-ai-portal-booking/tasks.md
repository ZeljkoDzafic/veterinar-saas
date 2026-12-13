# Tasks 006 — Tender P0: AI nacrt, zakazivanje kroz portal, mobilni backend

## Kod (gotovo u grani `feat/tender-ai-portal-booking`)
- [x] TB-01 AI gateway iza flaga: `AiGateway`, `NullAiGateway`, `AnthropicAiGateway` (bez ključa), `PiiRedactor`, `OutputGuard` (+ izmišljeni brojevi), `NoteDraftService` (nacrt, potvrda, odbacivanje, audit bez sadržaja); ADR-0017
- [x] TB-02 Filament: sekcija "AI nacrt bilješke" u kartonu samo kad je flag uključen; nacrt van kartona do izričite potvrde veterinara
- [x] TB-03 Testovi AI sa fake providerom (bez mreže)
- [x] TB-04 `OwnerBookingService` + `GET /portal/booking/*` + `POST /portal/appointments` (uz postojeće otkazivanje); vlasnik bez RLS prava upisa
- [x] TB-05 Migracija `0050_01_01_000060`: `owner_favorites`, `lost_pet_reports`, `animal_public_profiles`, `promo_banners` (FORCE RLS, vlasničke politike), `db/schema.sql`, `tenant-tables.php`, `CHANGE_AUDITED`
- [x] TB-06 API: favoriti, izgubljeni ljubimac (portal + javno), QR profil (portal + javno + `/pet/{token}`), baneri (portal + javno); `openapi.yaml` (obje kopije)
- [x] TB-07 Filament `PromoBannerResource`; lang `ai.php`, `mobile.php` (sr latinica, "termin"; en, bs, hr, sr-Cyrl)
- [x] TB-08 Testovi: zakazivanje, mobilne stavke, RLS vlasnik A/B, Filament baneri
- [x] TB-09 Ispravka `Schedule` cast `'time'` (slobodni termini su padali)

## Ostaje u kodu (nije urađeno)
- [x] TB-10 (ZASTARJELA OZNAKA: `mobile/lib/screens/portal/booking_screen.dart`, `favorites_screen.dart`, `lost_pets_screen.dart`, `pet_qr_screen.dart`, `mobile/lib/widgets/banner_strip.dart`) Flutter ekrani za zakazivanje, favorite, izgubljenog ljubimca, QR profil, banere
- [x] TB-11 (faza 8: `ReassignPractitionerAction`, `SchedulingService::reassignPractitioner`, `tests/Feature/Filament/ReassignPractitionerTest.php`) Prebacivanje termina na drugog veterinara u Practice UI (dio P0-8, nije dirano; konflikt sa radom na kalendaru/statusima)
- [x] TB-12 (faza 8: `LostPetReportResource`, `tests/Feature/Filament/LostPetReportResourceTest.php`) Osoblje: pregled prijava izgubljenih ljubimaca i pretraga po mikročipu/QR referenci u Practice panelu (sada se ambulanta povezuje sa vlasnikom ručno)
- [x] TB-13 (faza 8, kod iza `PORTAL_LOST_PET_PHOTOS_ENABLED`, zadano ISKLJUČENO do odluka O-7/O-8; `LostPetPhotoService`, `tests/Feature/Portal/LostPetPhotoTest.php`; javni URL nije potpisan nego neprobojan `public_id` aktivne prijave, metapodaci se uklanjaju ponovnim kodiranjem) Fotografija izgubljenog ljubimca
- [x] TB-14 (dio: vlasnikov dio profila ljubimca: nadimak, napomene, kontakt preference, fotografija; ADR-0023, tabela `animal_owner_profiles`, `OwnerPetProfileService`, `tests/Feature/Portal/OwnerPetProfileTest.php`, `tests/Feature/PortalWeb/OwnerWebPetProfileTest.php`. NIJE urađeno: javni pregled veterinara po ID-u, protivrječi odluci iz `FavoritesController` = ODLUKA; zahtjev ambulanti za ispravku mikročipa/vrste/rase/datuma rođenja) Uređivanje profila ljubimca od strane vlasnika (slika, naziv) i javni pregled veterinara po ID-u (P0-9)
- [x] TB-15 (faza 8: osoblje `StaffRequestNotifier`; vlasnik dobija potvrdu kad se termin potvrdi, C-14 `AppointmentConfirmationService`; testovi `OwnerBookingTest`, `PublicBookingTrustTest`, `ConfirmationAndWaitlistCascadeTest`) Obavještenje vlasniku/osoblju o novom zahtjevu termina iz portala (kaskada podsjetnika je zaseban zadatak D-02)
- [ ] TB-16 AI van nacrta bilješke (asistencija dijagnostici, protokoli): NE graditi bez odluka O-1..O-6 i kliničkog sadržaja

## Odluke (nisu kod; vlasnik proizvoda / pravno lice / stručnjak)
- [ ] O-1 AI provajder i ugovor: DPA/obrada u ime ambulante, zero-retention, pisana potvrda da se ne trenira na podacima
- [ ] O-2 Regija obrade (EU?) i pravni pregled prenosa podataka van BiH/EU
- [ ] O-3 DPIA / procjena uticaja: unos obrade "AI nacrt bilješke" (nova obrada zdravstvenih podataka kod treće strane)
- [ ] O-4 Trošak provajdera u ponudi (tender: AI uključen 12 mjeseci) i ko drži račun/ključ
- [ ] O-5 Klinički pregled prompta i evaluacija po jezicima (bs/sr/hr/en) od strane licenciranog veterinara prije uključenja flaga
- [ ] O-6 Obim AI po tenderu 2.11 (dijagnostika/protokoli): izvor odobrenog kliničkog sadržaja; doze iz modela se NE generišu
- [ ] O-7 Politika javnih prijava izgubljenih ljubimaca: ko moderira, rok isteka (zadano 60 dana), postupak za zlouporabu
- [ ] O-8 Pravna ocjena javnog QR profila i objave podataka (GDPR/ZZPL, saglasnost vlasnika, retencija)
- [ ] O-9 Pravilo potvrde termina iz portala: automatska potvrda za `direct` usluge (zadano uključeno) ili uvijek ručna
- [ ] O-10 Je li dozvoljeno da jedan vlasnički zapis (po ambulanti) bira favorite u drugim ambulantama (sada da, samo ambulante); veza sa jedinstvenim vlasničkim identitetom (ADR-0016 otvoreno)
