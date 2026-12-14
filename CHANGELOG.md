# Changelog

Format: [Keep a Changelog](https://keepachangelog.com/). Datumi su 2026.

## [Unreleased]

### Fiskalizacija RS (OFS) i naplata pretplate (grana `feat/fiscal-payments`)
- Naplata pretplate platforme: `PAYMENTS_DRIVER=manual|monri|stripe` (zadano `manual`, fail-closed), interni model `subscription_payments` + `payment_webhook_events` (migracija 0150_01_01_000002, FORCE RLS, `db/schema.sql`), `SubscriptionPayments` servis (ručna potvrda platform admina, potpisani Monri/Stripe webhook, idempotentno), događaj `payment.confirmed`, resurs "Uplate pretplate" u Platform panelu, dugme "Plati plan" u "Plan i potrošnja", `subscription-payments:remind`. Do sada je plan dodjeljivan ručno bez evidencije uplate. Vidi `docs/PAYMENTS.md`.
- Fiskalizacija Republike Srpske preko OFS ESIR API-ja preneseno iz pilota (dental-saas): `app/Support/Fiscal/*`, `app/Domain/Billing/Fiscalization/Ofs/*`, tabele `fiscal_settings`, `fiscal_outbox`, `fiscal_receipts`, `fiscal_item_codes` (migracija 0150, FORCE RLS, `db/schema.sql`), `fiscal:process` / `fiscal:reconcile`, stranica "Fiskalizacija", `InvoiceFiscalObserver`. Isključeno zadano, neprovjereno na uređaju. Vidi `docs/FISCALIZATION-RS-OFS.md`, ADR-0024.
- Uklonjeno: `FbiAdapter` i izmišljeni adapteri/endpointi; `FiscalizationService` je tanak ulaz (samo `rs`); stari zapis više ne čuva ime vlasnika, adresu ni cio zahtjev. Jurisdikcija je iz organizacije (ručni izbor, inače grad iz geo liste); zadana vrijednost `fbi` je uklonjena.

### Zatvaranje preostalih kodnih stavki, faza 8 (grana `feat/finish-all`)
- Panel: prebacivanje termina na drugog veterinara (TB-11, `SchedulingService::reassignPractitioner` + audit), prijave izgubljenih ljubimaca sa pretragom po čipu/UUID-u (TB-12), lista čekanja za osoblje (D-03), kartica "Prilozi" u kartonu životinje sa `AnimalAttachmentService` (tip iz sadržaja, privatni disk, audit; stari obrazac dokumenta nije popunjavao obavezna polja), PDF nalaz iz uzorka privatan do oslobađanja (OP-11), početni widget karenci i uzoraka (OP-13), značka broja zahtjeva termina.
- Obavještenja: e-pošta osoblju o novom zahtjevu termina iz portala i javne forme, bez ličnih podataka u tekstu (TB-15); potvrda termina i ponuda sa liste čekanja idu istom kaskadom kanala kao podsjetnik (C-14, svrhe `confirmation` i `waitlist`, nove env varijable `CONFIRMATION_CHANNEL_ORDER`, `WAITLIST_CHANNEL_ORDER`, `WHATSAPP_TEMPLATE_CONFIRMATION|WAITLIST`).
- Vlasnički portal: povezivanje i prekid kanala poruka (C-12: `/moj-portal/kanali`, `/api/portal/channels*`), dijeljenje kartona iz weba (W-16), prikaz depozita/paketa PRIJE potvrde termina, `POST /api/public/owner-requests` (brisanje/izvoz naloga iz aplikacije, isti neutralan odgovor kao web obrazac), fotografija izgubljenog ljubimca (TB-13) iza `PORTAL_LOST_PET_PHOTOS_ENABLED` (zadano isključeno: ponovno kodiranje bez EXIF-a, ograničenja, brisanje sa prijavom).
- E-02: automatsko iskorištavanje paketa pri zakazivanju (`PACKAGE_AUTO_REDEEM`), NACRT kreditne note kao zapis stanja pri povratu (`DEPOSIT_CREDIT_NOTE_DRAFT`, nikad se ne izdaje ni fiskalizuje), izvještaj o depozitima i paketima (stranica + CSV). Ispravljeno: poređenje ID-eva u `PackageService::redeem` je tvrdo tipizirano i padalo na tek kreiranom terminu.
- Migracija `0120_01_01_000001` (`lost_pet_reports.photo_path`, `photo_updated_at`), `db/schema.sql` ažuriran, OpenAPI (obje kopije identične) dopunjen.
- Mobilna aplikacija: ekran depozita i paketa i zahtjev za brisanje naloga/izvoz podataka u aplikaciji; ARB bs, hr, sr, sr-Cyrl, en; generisani `app_localizations*.dart` regenerisan (uključujući `hr` i `sr`). Provjereno u `ghcr.io/cirruslabs/flutter:stable`: `flutter analyze --fatal-infos` bez nalaza, `flutter test` 100 testova prolazi.
- Higijena: PHPStan bez novih nalaza (baseline 133 nepromijenjen), Pint čist, obrisan zastarjeli `platform/docker/Caddyfile` (php-fpm), ispravljene zastarjele oznake u `tasks.md` i `docs/RELEASE-CHECKLIST.md`. Filament 4 struktura direktorija ostaje odgođena (nova provjera u `docs/architecture/FILAMENT4-STRUCTURE.md`).

### Planovi, depoziti i paketi, AI nacrt po ambulanti, registar čipova (grana `feat/d01-e02-e04-e05`, ADR-0020, ADR-0021, ADR-0022)
- D-01 planovi: `config/plans.php` (limiti i entitlements, cijene `null`, primjeri označeni), `PlanCatalog` + `EntitlementService` (`can`, `limit`, `usage`), plan po organizaciji (`organizations.plan_code`, trial, odgoda, istek na `fallback`), provedba korisnika/jedinica grupacije (nikad iznad 5/20/100)/životinja/vlasnika/pohrane/API ključeva/kanala, Filament dodjela plana i stranica "Plan i potrošnja", audit. Iza `PLAN_ENTITLEMENTS_ENABLED` (zadano isključeno: ponašanje isto kao prije); prekoračenje je poruka (422), nikad 500.
- E-04 AI: regresija `OutputGuard` na sr/bs/hr/en (dijagnoza, terapija, doze, brojevi van diktata), minutni i dnevni limit po ambulanti, brojač `ai_usage_daily` (bez teksta), prekidač po ambulanti (platforma + entitlement `ai_note_draft` + izričit izbor ambulante), audit bez teksta. Odluke O-1..O-6 ostaju otvorene.
- E-02 depoziti i paketi (iza `DEPOSITS_PACKAGES_ENABLED`, zadano isključeno): pravilo depozita po usluzi, `appointment_deposits` mašina stanja (uplata, istek, povrat, zadržavanje, prenos na račun), `PaymentGateway` + `NullPaymentGateway` fail-closed (nema provajdera ni ključeva), paketi (kupovina uz račun-nacrt, stanje, iskorištavanje po terminu, istek, povrat po konfigurisanom pravilu), `deposits:reconcile`, Filament resursi, vlasnik: `GET /api/portal/deposits|packages` i `/moj-portal/depoziti` (samo čitanje). Fiskalizacija se ne poziva i ostaje isključena. Migracija `0110_01_01_000004`: 4 tenant tabele (FORCE RLS, owner SELECT politike).
- E-05 čipovi: `AnimalRegistryGateway` + `NullRegistryGateway` fail-closed, pretraga po čipu u ambulanti i naziv sestrinske jedinice u grupaciji, upozorenje na duplikat, javni `POST /api/public/lost-pets/lookup` (aktivne prijave, bez vlasnika). Uklonjena globalna UNIQUE veza `animals.microchip` (migracija `0110_01_01_000003`: curila je postojanje čipa druge ambulante i protivrječila odluci iz D-04).
- `db/schema.sql` regenerisan, OpenAPI (obje kopije) dopunjen, tenant inventar (`ai_usage_daily`, `appointment_deposits`, `owner_packages`, `owner_package_redemptions`, `service_packages`), lang sr/bs/hr/en/sr-Cyrl (`plans`, `deposits`, `packages`, `registry`, `ai`). Ljudska provjera prevoda i dalje otvorena.

### Zatvaranje preostalih kodnih stavki (grana `feat/close-final`)
- PHPStan: `BadgeColumn` zamijenjen sa `TextColumn::badge()` (25 datoteka), baseline smanjen sa 275 na 133 nalaza uz obrazloženje svake grupe u zaglavlju `phpstan-baseline.neon`; analiza čista.
- Composer: uklonjeni nekorišteni paketi (activitylog, health, schedule-monitor, webhook-client/server, responsecache, fractal, sluggable, translatable, permission, scout, telescope, cashier, excel, l5-swagger, swagger-php, predis, google2fa-laravel, sail, pest, rector, boost i dr.) nakon provjere nula referenci; `stripe/stripe-php` sada eksplicitan (koristi ga `PaymentWebhookController`).
- Testovi: `tests/bootstrap.php` fiksira array/sync drivere i `APP_DEBUG=false` (uzrok povremenog pada `tests/Feature/PortalWeb`: dijeljeni Redis brojači kad okruženje ima `CACHE_STORE=redis`), `DeterministicThrottle` trait, migracija `0080` sa `CREATE OR REPLACE FUNCTION`.
- Flutter ARB: `sr`, `hr`, `sr_Cyrl` (generisani Dart nije regenerisan, vidi tasks.md F-04).
- Panel: nove slike `docs/marketing/screenshots/admin-{login,dashboard,animals,animal-form}-{1280,360}-{light,dark}.png` (headless Chromium u Dockeru, demo seed); oznake kolona Ime/Spol u listi pacijenata.
- Filament 4 struktura direktorija: odgođena, vidi `docs/architecture/FILAMENT4-STRUCTURE.md`.

### Kaskada kanala za kod i podsjetnike (grana `feat/otp-channel-cascade`, spec 008, ADR-0019)
- SMS je opcioni i zadnji. Kod za prijavu vlasnika (API i web) i podsjetnici termina idu istom kaskadom: Telegram, Viber, WhatsApp, SMS, e-pošta (+ push za podsjetnike), redoslijed iz `OTP_CHANNEL_ORDER` / `REMINDER_CHANNEL_ORDER`, zaseban flag po kanalu (sve zadano isključeno), fallback pri neuspjehu, saglasnost po kanalu u `owners.preferences.consent_channels`.
- Povezivanje na prijemu (jednokratan link/QR iz kartona vlasnika), webhook-ovi `/api/webhooks/channels/{telegram|viber|whatsapp}` (potpis, replay, STOP), Filament "Kanali poruka" (bez tajni). Migracija `0100`: `owner_channel_links`, `owner_channel_link_tokens`, `organization_channel_settings`, `channel_webhook_events` (FORCE RLS). `SendOtpSms` zamijenjen sa `DeliverPortalOtp` (isprazniti red pri deployu). Bez ključeva u repou; `docs/CHANNELS.md` navodi šta mora čovjek.

### Vlasnički web portal i PWA (grana `feat/owner-web-portal-pwa`, spec 007, ADR-0018)
- `/moj-portal`: prijava telefon + SMS kod (serverska sesija, limiti dijeljeni sa API-jem, bez enumeracije), izbor ambulante, početna sa ID karticama, ljubimci, gazdinstva/stada/grla, zdravlje, karence (istaknuto, "pomoć, ne pravni savjet"), uzorci sa nalazima i PDF, termini (zakazivanje kroz `OwnerBookingService`, otkazivanje, ICS), dokumenti, podsjetnici, obavještenja, saglasnosti, omiljeno, izgubljeni ljubimac, QR, izvoz podataka.
- Web zove API kontrolere u procesu (`PortalApiBridge`): isti oblici, pravila, audit i owner-scoped RLS kontekst; nova polja u API odgovorima: `species_code`, `animal_id`. Bez nove tabele.
- PWA: manifest, scoped service worker (samo statička ljuska, nikakvi lični podaci), offline stranica, install prompt; CSP bez inline koda, `no-store`; lang sr, bs, hr, en, sr-Cyrl.
### Imenik veterinara u BiH (grana `feat/vet-directory-bih`, spec 006)
- Migracija `0060`: `directory_profiles` (nepreuzeti/preuzeti profili), `directory_claim_requests`, `directory_correction_requests` (globalne tabele, FORCE RLS: javnost čita samo active/claimed).
- Javni HTML imenik `/imenik` (filteri grad/vrsta/životinje/hitna/vikend, strane gradova, profil sa JSON-LD, sitemap, robots, ulazi za vlasnike ljubimaca i poljoprivrednike, najbliži grad u pregledniku bez slanja položaja).
- Preuzimanje profila (kod na javni kontakt ili ručna verifikacija, odobrenje kreira organizaciju i nalog), javna ispravka/uklanjanje; Filament platform resursi; seed CSV i `directory:import`; lang sr/en/bs/hr/sr-Cyrl.
### Tender P0: AI nacrt bilješke, zakazivanje kroz portal, mobilni backend (grana `feat/tender-ai-portal-booking`, spec 006)
- AI (ADR-0017): `app/Domain/Clinical/Ai/*` (gateway, `NullAiGateway`, `AnthropicAiGateway` bez ključa, `OutputGuard`, `NoteDraftService`) + `PiiRedactor`; ISKLJUČENO (`AI_NOTE_DRAFT_ENABLED=false`); nacrt van kartona do izričite potvrde veterinara; audit bez sadržaja; sekcija u kartonu samo uz uključen flag. Preduslovi (DPA, regija, DPIA, klinički pregled) su odluke u `tasks.md`.
- Portal: zakazivanje termina za prijavljenog vlasnika (`GET /portal/booking/services|practitioners|slots`, `POST /portal/appointments`) kroz `OwnerBookingService`; vlasnik i dalje nema RLS pravo upisa u `appointments`.
- Mobilni backend (migracija `0050_01_01_000060`): favoriti, prijava izgubljenog ljubimca (javna lista bez podataka vlasnika i koordinata), javni QR profil ljubimca (opt-in, rotacija/opoziv, `/pet/{token}`), promo baneri (Practice `PromoBannerResource`, `GET /public/{slug}/banners`, `GET /portal/banners`). FORCE RLS, `tenant-tables.php`, `db/schema.sql`, audit, OpenAPI (obje kopije), lang (sr, en, bs, hr, sr-Cyrl).
- Fixed: `Schedule` model je imao nevažeći `'time'` cast, pa je izračun slobodnih termina padao čim postoji raspored.

### Mobile owner app (grana `feat/mobile-owner-screens`)
- Prijava jednokratnim kodom, token u sigurnom skladištu; portal tabovi po tipu vlasnika (ljubimci / stočar / oba): ID kartica ljubimca, vakcinacije, dehelmintizacije, težine, termini (otkazivanje, ICS), dokumenti, gazdinstva, grla, događaji stada, reprodukcija, karence (dani do isteka, "pomoć, ne pravni savjet"), uzorci sa rezultatima, referencama, zastavicama i PDF nalazom, podsjetnici, obavještenja.
- Push registracija uređaja iza `PUSH_ENABLED` bez Firebase-a i ključeva. Dizajn: Quicksand + Figtree, šumsko zelena + pješčana, line-art siluete. ARB: bs, en. Testovi: modeli, klijent, sesija, push, ključni ekrani.

### Owner portal: livestock, samples, reminders, push (grana `feat/owner-portal-livestock-samples`, spec 005)
- Migracija `0033`: `herd_animals`, `herd_health_events`, `reproductive_events`, `lab_samples`, `owner_devices` (FORCE RLS po ordinaciji) i vlasničke SELECT politike (stado/grla/karence/uzorci/dokumenti/obavještenja samo vlastiti redovi; uzorak tek kad ga veterinar oslobodi).
- Portal API: `/portal/farms`, grla, događaji stada, reprodukcija, `/withdrawals` (karenca sa datumom isteka, aktivno upozorenje, disclaimer), `/samples`, `/reminders`, `/documents`, težina, dehelmintizacije, obavještenja, push uređaji (iza `PUSH_ENABLED`, bez provajdera). OpenAPI ažuriran.
- Filament: `LabSampleResource`, upravljanje grlima, zdravstvenim i reproduktivnim događajima na gazdinstvu.
- Lang: `owner_portal.php` (sr, en, bs, hr, sr-Cyrl). Karenca i očekivano teljenje upisuje veterinar; prikaz je pomoć, ne pravni savjet.

### Security and portal (faza 3, grana `feature/phase3`; zadaci A-10..A-15, N13; vidi `docs/AUDIT-2026-12.md` odjeljak 11)
- **A-10 / N4** Vlasnički portal radi pod RLS-om: token pripada `Owner` redu (abilities `portal`, `org:<id>`, `owner:<id>`), `auth:portal` prihvata samo takav token, `portal.owner` provjerava ability-je i vlasnika pri svakom zahtjevu i postavlja `app.current_owner_id`; migracija `0031` (owner-scoped SELECT, UPDATE/INSERT samo vlastitih saglasnosti); kontroleri prepisani (allow-liste, audit čitanja); anonimizacija vlasnika briše tokene. ADR-0016 (PRIJEDLOG).
- **Saglasnosti kroz portal** Dijeljenje kartona jedne životinje sa drugom ambulantom iz direktorijuma (istek obavezan, opoziv) i marketinški pristanak po namjeni sa verzijom teksta. Pristup vlastitim podacima više ne zavisi od reda u `consents`. Uklonjen opšti `POST /portal/consents`.
- **A-11 / N5** Anonimno zakazivanje ne prima `animal_id`/`owner_id`: nova nepotvrđena evidencija i termin `requested`; hitne i staff-only usluge se odbijaju; limiter po telefonu; slot upit ne otkriva postojanje životinje.
- **A-12 / N6** Koordinate samo u POST tijelu (`POST /public/practices/search`, `POST /public/emergency/nearby`); `lat`/`lng` u URL-u daje 422; Caddy log filter (NEPROVJEREN); ugovor, mobilni klijent i testovi ažurirani.
- **A-13 / N12** `audit_logs` particionisan po mjesecu (`0032`, migracija čuva podatke i provjerava broj redova), append-only očuvan na roditelju i particijama, `php artisan audit:partitions` (dnevno), `deploy:check audit_partitions`, retencija samo izvještava/detachuje (`AUDIT_RETENTION_MONTHS`, rok NEPOTVRĐEN).
- **A-14 / N11** `db/schema.sql` regenerisan (`scripts/dump-schema.sh`), `SchemaDriftTest`, CI job `schema-drift`.
- **A-15** `OrganizationTokens` i `token.org` (token vezan za organizaciju, članstvo se provjerava pri svakom zahtjevu), test koji zabranjuje `auth:sanctum`; `SystemContextUsageTest` (svako korištenje sistemske role je pregledano i navedeno).
- **N13** `FiscalizeInvoice` (fail-closed: bez uključene jurisdikcije ne radi ništa) i `GenerateCertificatePdf` (dompdf, privatni disk, samo važeći certifikat).

### Fixed (faza 3)
- Javni hitni tok: `EmergencyRoutingService` je padao (500) za ambulante sa dežurnom smjenom (`'time'` nije Eloquent cast); jedna definicija "dežuran sada".
- `AuditLogger`/`TenantContext` više ne mješaju ID vlasnika sa ID-em korisnika; `ReadAuditAggregator` rekurzija; `PrivacyAudit` bez `RETURNING`; `OrganizationRunner` kroz `SystemContext`.
- `tests/TestCase` više ne briše enum tipove u svakom testu; `ci.yml` bez dupliranog `defaults`.
- Mobile: `pubspec.yaml` se razrješava (uklonjene nekorištene i nepostojeće zavisnosti), `flutter analyze --fatal-infos` čist, 7 testova, CI job `mobile`.

### Changed (faza 3)
- Sanctum `guard => []` (samo bearer tokeni). `GET /public/emergency/nearby` ne postoji (POST). Ugovor `openapi.yaml` ažuriran.

### Security (faza 2, zadaci A-01..A-09, B-04; vidi `docs/AUDIT-2026-12.md` odjeljak 10)
- **A-01** Tenant se izvodi samo iz članstva korisnika; `X-Organization-ID` i ulaz zahtjeva se ne koriste za izbor organizacije, neslaganje daje uniforman 404; validiran `POST /organizations/switch`.
- **A-02** RLS stvarno aktivan: kontekst po zahtjevu, queue jobu i komandi (`TenantContext`, `InTenantContext`, `TenantRunner`), runtime rola `veterinar_app` (NOSUPERUSER NOBYPASSRLS) i sistemska `veterinar_system` samo preko `SystemContext`; RLS + FORCE za `memberships`, `organization_locales`, dječje tabele i `consent_audit_log`; globalni katalozi samo za čitanje. `db/bootstrap.sql`. `deploy:check` prolazi pod pravom ulogom (nove provjere: sistemska rola, FORCE, politike, audit append-only, MFA).
- **A-03** `AuditLogger`: append-only (UPDATE/DELETE/TRUNCATE blokirani triggerom i privilegijama), događaji izmjene (samo imena polja), čitanje kartona (agregirano po zahtjevu), auth/tenant/platform događaji; metadata očišćena od PII i tajni.
- **A-04** MFA za osoblje: email kod (hash, istek, 5 pokušaja) i opcioni TOTP (šifrovan secret); obavezno u produkciji (`STAFF_MFA_REQUIRED`).
- **A-05/A-09** Hitni tok: status preko nepredvidivog tokena (u bazi samo hash), anonimni poziv ne prima/ne vezuje tuđe `animal_id`/`owner_id`, koordinate se ne čuvaju niti ulaze u queue (samo id praktike i km), queue payload je id slučaja; uklonjene kolone `owners.latitude/longitude/geocode_*`.
- **A-06** Portal OTP: bcrypt hash, 10 min, 5 pokušaja, jednokratan, uniformni odgovori; `SendOtpSms` job (šifrovan payload, ne loguje kod, fail-closed bez provajdera).
- **A-07** `platform_admin` bez implicitnog kliničkog pristupa (uklonjen `Gate::before`, platform scope u RLS-u bez kliničkih tabela).
- **A-08** Potpisi webhookova: Stripe, PayPal (verify API, fail-closed), WhatsApp, Viber, SMS; bez tajne endpoint odgovara 503.
- **B-04** Tenant-isolation suite generisan iz šeme (51 tenant tabela + dječje tabele), `TenantRowFactory`, test inventara svih tabela.

### Fixed (otkriveno stvarnim pokretanjem panela pod neprivilegovanom ulogom)
- Practice panel nije mogao renderovati stranicu: nepostojeće heroicons, grupe+stavke sa ikonama, `User` bez `FilamentUser`/`HasName`.
- Nedostajale migracije `personal_access_tokens`, `password_reset_tokens`.
- `spatie/laravel-multitenancy` lomio queue jobove (neutralisano konfiguracijom).
- Hitni tok: `organization_id NOT NULL` pri javnom unosu, neispravan jsonb upit, nedefinisana `$species`.
- Zajednički `notification_templates` mogao se preuzeti od tenanta; Stripe uplata se bilježila dvaput.

### Changed
- `docker-compose.prod.yml`: migracije kroz `--database=pgsql_migration` (vlasnik), aplikacija radi kao `veterinar_app`. `docker-compose.yml`: dev postgres kreira role pri prvom startu.
- `TenantContext` je `scoped` (po zahtjevu/jobu), ne singleton.
- `docs/architecture/adr/ADR-0014`: prijedlog usklađivanja stacka (11/3.3 → 12/4), čeka odluku.

### Added (port iz dental-saas, grana `feature/port-from-dental`; vidi docs/PORT-FROM-DENTAL.md)
- Brisanje i izvoz naloga vlasnika: javni zahtjev (isti odgovor za svaku adresu), jednokratan potpisan link koji izvršava tek POST, grace period, anonimizacija uz minimalan zapis, JSON izvoz.
- Marketinški pristanak (`marketing_consents`), rođendanske čestitke za ljubimce i recall (kontrola, revakcinacija) samo uz pristanak; odjava jednim klikom.
- Dijeljenje kartona između ambulanti uz saglasnost (`ConsentSharingService`, `SharedRecordReader`).
- API ključevi po ambulanti, integracioni API, test sinhronizacije ugovora i ruta, javni `/api-docs`.
- Retention review/report (dry-run) i pregled za platform admina; okvir statutornih izvještaja (NEPOTVRĐENO).
- Imenik: ograničeni ulazi, filter `emergency` (dežurna sada), `no-store`.
- Migracije 0017_01_01_000030..32, `PORT-0001` ADR, `phpstan-baseline-port.neon`.

### Napomene
- Nema `personal_access_tokens` ni `jobs` migracije u repou (Sanctum tokeni i database queue ne rade dok se ne dodaju).
- Nije verifikovano: Flutter, CI.

### Added
- Audit repoa (`docs/AUDIT-2026-12.md`), plan pariteta sa konkurencijom (`docs/PARITY-PLAN.md`), spec-kit 004.
- `deploy:check` kao stvarna release kapija (izlazni kod 1 pri padu) i `docs/DEPLOYMENT.md`.
- Srpska latinica kao zadani jezik; `SetUiLocale` middleware; `lang/{sr,bs,hr,en,sr-Cyrl}`.
- Testovi: smoke rute, container bindings, duple registracije listenera, RLS inventar, fiskalni fail-closed, API hardening, deploy:check.
- gitleaks u CI-ju.

### Changed
- CI popravljen (radni direktoriji; uklonjen nepostojeći schema-drift job i `echo` deploy jobovi).
- Sanctum tokeni ističu (zadano 30 dana, `SANCTUM_TOKEN_EXPIRATION_MINUTES`).
- Javne i portal rute imaju throttling; hitni POST strože (10/min).
- Fiskalizacija: sve jurisdikcije isključene zadano, adapteri se kreiraju lijeno, stavke računa neutralne ("Usluga").
- PHPStan baseline (71 zatečen nalaz) tako da analiza čuva novi kod; Pint primijenjen.

### Fixed
- Nedostajući importi (`Str`, `Storage`, `Number`, `Log`, `Mail`), nepostojeći `VaccinationReminderMail`, link na nepostojeći `InventoryBatchResource`.
- `/` i `/dashboard` vraćali 500 (Jetstream referenca); `/` preusmjerava na `/practice`.
- OTP prijava vlasnika bila iza `auth:sanctum` (nedostupna).
- `FiscalizationService` se nije mogao kreirati bez certifikata.
- `emergency:cleanup` neispravan `in` operator; mrtvi Laravel 10 Kernel-i uklonjeni, raspored premješten u `routes/console.php`.
- Generirani artefakti (`storage/framework`, `bootstrap/cache`) uklonjeni iz gita.

### Known issues (vidi audit odjeljak 10)
- Vlasnički portal (autentifikovane rute) nije funkcionalan (N4); anonimno zakazivanje prima `animal_id`/`owner_id` (N5); koordinate u query stringu (N6); `db/schema.sql` nije regenerisan (N11); `audit_logs` nije particionisan (N12).
