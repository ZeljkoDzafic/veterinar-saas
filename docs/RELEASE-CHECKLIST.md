# Release checklist: Moj Veterinar (mojveterinar.net)

> Preporuka za ljudski pregled, ne definitivan zaključak. Stanje: 2026-12-12, glavna grana. Proizvod nikad nije deployovan; ništa ovdje nije provjereno na živom sistemu.
>
> Vlasnik stavke: **[ti]** = Željko (ručno), **[ja-kod]** = izmjena koda/konfiguracije u repou, **[3.strana]** = advokat, provajder, prodavnica, stručnjak.
> Povezano: `docs/DEPLOY-COOLIFY-mojveterinar.md`, `docs/DEPLOYMENT.md`, `docs/CHANNELS.md`, `docs/AUDIT-2026-12.md`, `platform/.env.production.example`, `scripts/smoke.sh`, `mobile/PLAY_RELEASE_CHECKLIST.md`, `mobile/PLAY_STORE_LISTING.md`, `/PLAN-DEPLOY-OBJAVA-2026-12.md` §2.7 i §6.6, `/TENDER-VETERINAR-ANALIZA-2026-12.md`, `/MARKETING-PLAN-2026-12.md`.

## A. Spremno u kodu (main)

- [x] Laravel 12 + Filament 4 + PHP 8.4 + PostgreSQL 17 + Redis + Horizon; paneli `/practice` (ambulante) i `/platform`. Dokaz: `platform/composer.json` (`laravel/framework ^12.0`, `filament/filament ^4.0`, `php ^8.4`), `docs/architecture/adr/ADR-0014-uskladjivanje-stacka.md` (IZVRŠENO).
- [x] Multi-tenant RLS, tri DB role, `deploy:check` (15 provjera), append-only particionisan `audit_logs` (ADR-0015).
- [x] Vlasnički portal: API + web `/moj-portal` + PWA (ADR-0016, ADR-0018); javni imenik `/imenik`; hitni tok bez prijave (koordinate samo u POST tijelu).
- [x] Kaskada kanala za OTP i podsjetnike, svi isključeni zadano (ADR-0019, `docs/CHANNELS.md`).
- [x] AI nacrt bilješke iza flaga, isključen (ADR-0017); push iza `PUSH_ENABLED=false`; fiskalizacija fail-closed isključena.
- [x] Produkcijski `Dockerfile` (multi-stage: Node assets, composer `--no-dev`, FrankenPHP), `docker-compose.prod.yml` (migrate, app, worker, scheduler, ClamAV), healthcheck `/up`, produkcijski `php.ini`/OPcache, `.env.production.example`, `scripts/smoke.sh`.
- [ ] [ja-kod] Kontejneri rade kao root (nema `USER`); razmotriti `setcap` + `www-data` nakon testa builda.
- [ ] [ja-kod] Sentry paket nije instaliran (`SENTRY_DSN` se ne čita); dodati ako se želi.
- [x] `platform/docker/Caddyfile` (zaostao, php-fpm sintaksa, nije bio u slici) je obrisan; slika koristi zadani FrankenPHP Caddyfile bez access loga. Ostaje [ti]: ne uključivati access log na Traefik-u/Cloudflare-u bez filtera koordinata (vidi DEPLOY §0.7).
- [x] `LEGAL_REVIEWED` zastavica (zadano false), javne pravne stranice `/uslovi-koristenja`, `/politika-privatnosti`, `/politika-kolacica`, `/obrada-podataka`, `/pravne-informacije`, `/zahtjev-podataka`, linkovi u podnožju i pri registraciji vlasnika: vidi `docs/LEGAL.md` (tekstovi su NACRT).
- [ ] [ja-kod] In-app brisanje naloga u mobilnoj aplikaciji nije građeno (Play i Apple ga traže); web `/vlasnik/zahtjev` postoji.

## B. Prije prvog deploya

- [ ] [ti] Docker build slike lokalno ili u Coolify-ju bar jednom (nije izvršeno pri pripremi: Docker daemon nije bio dostupan).
- [ ] [ti] Coolify: PostgreSQL 17 + Redis 7 resursi u istom projektu/mreži kao aplikacija.
- [ ] [ti] `db/bootstrap.sql` kroz psql nad ispravnom bazom (`veterinar_app`, `veterinar_system`); `DB_USERNAME=veterinar_app`.
- [ ] [ti] Env iz `platform/.env.production.example` (novi `APP_KEY` u password manageru, `APP_TIMEZONE=UTC`, `SESSION_SECURE_COOKIE=true`, `STAFF_MFA_REQUIRED=true`, SMTP, `DB_MIGRATION_*`).
- [ ] [ti] Backup baze prije migracija (migracija `0028` nepovratno briše koordinate vlasnika; na praznoj bazi bez posljedica).
- [ ] [ti] Migracije kroz servis `migrate` (`--database=pgsql_migration`); seed samo `CountrySeeder`, `RoleSeeder`, `SpeciesSeeder`, `VaccineSeeder` (NE `db:seed` bez klase, NE demo).
- [ ] [ti] Prvi platform admin (tinker, DEPLOY §7) tek nakon provjere SMTP-a; `php artisan audit:partitions`; `php artisan deploy:check` = prolazi.
- [ ] [ti] Cloudflare DNS (`A @`, `A www`, DNS only dok se ne izda certifikat), TLS, potom proxy + Full (strict).
- [ ] [ti] `scripts/smoke.sh https://mojveterinar.net` bez FAIL; ručni smoke sa SINTETIČKIM podacima (ambulanta, vlasnik, ljubimac, termin, prilog).
- [ ] [ti] Restore drill (backup u novu bazu, provjera čitljivosti) bar jednom prije pravih podataka.
- [ ] [ti] Staging ili probni domen prije produkcije (pretpostavka: dovoljan privremeni subdomen; nije dogovoreno).

## C. Odluke vlasnika

- [ ] [ti] **Kanali za OTP vlasnika:** koji se uključuju (preporuka za start: Telegram, bez ugovora; Viber/WhatsApp traže poslovne naloge i šablone; SMS opciono zadnji, trošak). Bez uključenog kanala vlasnik se ne može prijaviti (namjerno). Alternativa: `OTP_EMAIL_ENABLED=true` (rizik pogrešne adrese).
- [ ] [ti] Prvi pilot bez vlasničkog portala (samo ambulante) ili sa Telegram kanalom?
- [ ] [ti] **applicationId** mobilne aplikacije: predloženo `net.mojveterinar.mobile` (NEPOTVRĐENO); ne može se mijenjati poslije prvog uploada.
- [ ] [ti] Domen API-ja za mobilnu: `https://mojveterinar.net/api` (NEPOTVRĐENO).
- [ ] [ti] **Hitni brojevi po državi** (`config/emergency.php`) potvrditi prije javnog puštanja (nepotvrđeno).
- [x] ADR-0014 odlučen i izvršen (Laravel 12 / Filament 4, vidi stavku A). [ ] [ti] ADR-0016: izbor ambulante kad isti telefon postoji u više (`PORTAL_OTP_REQUIRE_PRACTICE`).
- [ ] [ti] Cijene i planovi, probni period: javna stranica `/cijene` postoji i čita `config/pricing.php`; cijene su postavljene kao PREPORUKA od 2026-12-14 (basic 39 KM (20 EUR), standard 79 KM (40 EUR), group 179 KM (92 EUR) mjesečno; izvor `CIJENE-TRZISTE-2026-12.md`), a `config/plans.php` planovi su PRIMJERI. Prije objave: odluka o cijenama i planovima, `SALES_CONTACT_EMAIL`, provjera PDV/fiskalne napomene [PROVJERA]. Vidi `docs/PRICING.md`.
- [ ] [ti] Geocoding provajder za imenik/hitni tok (otvorena odluka; nikad koordinate pacijenta/vlasnika vanjskom servisu).
- [ ] [ti] Retencija: `AUDIT_RETENTION_MONTHS`, `RETENTION_APPLY` (pravna odluka; zadano čuvati / samo izvještaj).
- [ ] [ti] **Fotografija izgubljenog ljubimca** (`PORTAL_LOST_PET_PHOTOS_ENABLED`, zadano isključeno): ko moderira javne prijave, rok isteka, postupak za zloupotrebu i pravni pregled objave (O-7, O-8) prije uključenja.
- [ ] [ti] Naplata pretplate (`PAYMENTS_DRIVER`, zadano `manual`, [PAYMENTS.md](PAYMENTS.md)): upisati `PAYMENTS_MANUAL_BANK_ACCOUNT` i podatke primaoca (`LEGAL_COMPANY_*`), potvrditi iznose (`config/pricing.php` ili `PAYMENTS_SUBSCRIPTION_AMOUNT_*_MINOR`) i format poziva na broj sa bankom; bez toga se nalog ne izdaje i dugme "Plati plan" se ne prikazuje.
- [ ] [3.strana] Monri/Stripe za pretplatu: VLASTITI nalozi platforme (`PAYMENTS_MONRI_*`, `PAYMENTS_STRIPE_*`), ugovor i sandbox test potpisa i polja događaja prije uključivanja; fiskalni račun za pretplatu (slušalac `payment.confirmed`) čeka odluku poreskog savjetnika.
- [ ] [ti] **Depoziti i paketi** (`DEPOSITS_PACKAGES_ENABLED`): iznosi, cijene, PDV/fiskalni tretman, format broja kreditne note (nacrt `KN-...` je samo zapis stanja), pravila povrata po državi; `PACKAGE_AUTO_REDEEM` i `DEPOSIT_CREDIT_NOTE_DRAFT` su mehanike koje ambulanta može isključiti.
- [ ] [ti] Tender KJP "Veterinarska stanica": učešće da/ne (interni dokument, ne ide u marketing).
- [ ] [ti] Registracija djelatnosti/firma pošiljalac, SMTP provajder (npr. Brevo/Mailgun; nije izabran), uptime provajder.

## D. Podešavanje

- [ ] [ti] Coolify: aplikacija (Docker Compose, Base Directory `/`, `docker-compose.prod.yml`), domen samo na `app`, env, volumen `app-storage`.
- [ ] [ti] Cloudflare: DNS, Full (strict), WAF/rate limiting na `/practice/login`, `/platform/login`, `/api/portal/auth/otp/*`, `/moj-portal/prijava`; HSTS po odluci.
- [ ] [ti] Mail: SMTP, SPF, DKIM, DMARC za `mojveterinar.net`; test MFA koda osoblja (nikad `MAIL_MAILER=log`).
- [ ] [ti] Kanali (opciono, jedan po jedan, test na stvarnom nalogu): Telegram bot + `setWebhook`, Viber, WhatsApp Cloud API + šabloni `otp`/`reminder`, SMS (Infobip, oblik zahtjeva NEPOTVRĐEN). Vidi `docs/CHANNELS.md`.
- [ ] [ti] Firebase/FCM (samo ako se uključuje push; isključeno u prvom izdanju): `PUSH_ENABLED`, `PUSH_FCM_*`.
- [ ] [ti] Storage: S3-kompatibilan bucket (Hetzner Object Storage je pretpostavka) sa verzionisanjem, ili backup volumena.
- [ ] [ti] Backup baze (Coolify scheduled, S3 na odvojenom nalogu), uptime monitor na `/up`, retencija Docker logova.
- [ ] [ja-kod] Sentry (EU regija) ili GlitchTip: instalirati paket i dodati `SENTRY_DSN` (trenutno nije podržano).

## E. Treće strane i pravno

- [ ] [ti] Popuniti `LEGAL_COMPANY_*` i `LEGAL_PRIVACY_EMAIL` u produkciji; `LEGAL_REVIEWED=true` TEK poslije pisanog odobrenja advokata (dok je false: baner, noindex i upozorenje u admin panelu, vidi `docs/LEGAL.md` §3).
- [ ] [3.strana] Advokat: uslovi korištenja, politika privatnosti, kolačići, impressum (nacrti čekaju reviziju); DPA sa ambulantama (obrađivač), pristanci vlasnika (saglasnosti za dijeljenje, marketing), tekst pristanka za povezivanje kanala poruka.
- [ ] [3.strana] DPA sa svakim provajderom: hosting (Hetzner), Cloudflare, SMTP, S3, Telegram/Viber/WhatsApp/SMS, Firebase (ako push).
- [ ] [3.strana] DPIA (podaci o vlasnicima, zdravstveni podaci životinja, hitni tok, lokacije); retencija chat id-a i audit zapisa.
- [ ] [3.strana] Veterinarska struka: pregled sadržaja (vakcinacione šeme, karence, zakonski obrasci, statutory izvještaji `config/statutory_reports.php`, hitni brojevi), po jurisdikciji (BiH entiteti, Srbija, Sjeverna Makedonija, Hrvatska: nije potvrđeno koje države se pokrivaju).
- [ ] [3.strana] Fiskalizacija RS (OFS): zadano ISKLJUČENA (`FISCALIZATION_RS_ENABLED=false`), implementirana kao pilot i **nije provjerena na uređaju ni u sandboxu PURS** ([FISCALIZATION-RS-OFS.md](FISCALIZATION-RS-OFS.md)); preduslovi: odgovor PURS-a, ugovor/test uređaj OFS-a. Federacija BiH, Srbija i MK nemaju integraciju (ne mogu se uključiti).
- [ ] [ti] Ambulantama u BiH upisati entitet (`organizations.fiscalization_jurisdiction`: `rs` ili `fbi`) ili grad iz geo liste; bez toga je jurisdikcija neodrediva i fiskalizacija pada (fail-closed). Zadana vrijednost `fbi` je uklonjena (migracija 0150).
- [ ] [ti] Avansi (depozit, paket) NISU u OFS toku (`FiscalAdvanceGuard`) [PROVJERA]: ne uključivati mod `required` za ambulante koje ih koriste dok PURS ne odgovori.
- [ ] [3.strana] Provajder poruka: ugovor (Viber Business, Meta/WhatsApp verifikacija i šabloni, SMS operater i alfanumerički pošiljalac).
- [ ] [3.strana] Pentest prije pravih podataka (preporuka, nije obavezno u kodu).
- [ ] [ti] Ne reklamirati AI, fiskalizaciju, online naplatu, push dok nisu uključeni i provjereni.

## F. Mobilna aplikacija (vlasnik ljubimca; osoblje koristi web)

Stanje: Flutter kod u `mobile/lib` (prijava jednokratnim kodom, ljubimci, vakcinacije, termini, hitni ekran, saglasnosti). `android/` se generiše `flutter create` + `mobile/android_overlay` i **nije verifikovan buildom**; `ios/` ne postoji. Posljednja po redoslijedu objave (PLAN-DEPLOY §6.6).

- [ ] [ti] Odluka applicationId (vidi C) pa `flutter create` + overlay (`mobile/android_overlay/README.md`), provjera da se build završava.
- [ ] [ja-kod] Adaptive ikona (nije urađeno), 512x512 ikona i feature graphic 1024x500 (ne postoje), R8 mapping, `allowBackup=false`.
- [ ] [ti] Keystore i `android/key.properties` izvan repoa (backup keystore-a na dva mjesta; Play App Signing).
- [ ] [ti] `flutter build appbundle --release --dart-define=API_BASE_URL=https://mojveterinar.net/api` (domena NEPOTVRĐENA); test release builda na uređaju (prijava, hitni ekran + poziv `tel:`).
- [ ] [ti] Zavisnosti: README navodi Geolocator, `pubspec.yaml` ga nema; uskladiti (lokacija se ne traži, koordinate se ne čuvaju).
- [ ] [ti] Google Play Console: developer nalog; **zatvoreno testiranje: provjeriti aktuelno pravilo** (plan navodi 12 testera / 14 dana za lične naloge, NEPROVJERENO, moguće zastarjelo).
- [ ] [ti] Play: Data safety (izjava vlasniku/DPO; push isključen), URL politike privatnosti (čeka advokata), kategorija (nije određena; provjeriti da li veterinarske aplikacije potpadaju pod Health politiku: NEPROVJERENO), reviewer nalog (sintetički vlasnik; OTP traži radni kanal ili izuzetak za demo nalog).
- [ ] [ja-kod] Brisanje naloga u aplikaciji (Play i Apple traže); do tada web `/vlasnik/zahtjev` kao URL.
- [ ] [ti] Huawei AppGallery: nije prioritet (aplikacija bez push-a je pogodna; odluka po tržištu).
- [ ] [ti] Apple App Store: poslije Google Play; `ios/` se generiše, bundle ID se ne mijenja poslije App ID-a; Apple Developer nalog.

## G. Marketing spremnost

- [ ] [ti] `marketing/` direktorij je prazan (samo README i prazni `brand/`, `copy/`, `screenshots/`, `videos/`): logo/wordmark, copy, screenshotovi sa demo podacima (`docs/marketing/screenshots` postoji), video skripte i `videos/manifest.md`.
- [ ] [ti] Objave iz `/MARKETING-PLAN-2026-12.md` (W1-MOJV-LI, W1-MOJV-IG, W2-MOJV-IG, W3-MOJV-*, W4-MOJV-*): tekstovi su "u razvoju, tražimo pilot"; uskladiti sa stvarnim datumom izlaska.
- [ ] [ti] Ne reklamirati: AI, fiskalizaciju, online naplatu, push, cijene, reference; bez medicinskih savjeta (ton: topao, brižan).
- [ ] [ti] Play listing (`mobile/PLAY_STORE_LISTING.md`): grafika ne postoji; jezici bs, sr, hr, en.
- [ ] [ti] Video uputstva: nijedno snimljeno (video fajlovi se ne commituju, samo skripte/titlovi).
- [ ] [ti] Landing/javni imenik `/imenik` sa sitemap-om i robots (u kodu); prijava u Google Search Console poslije deploya.

## H. Poslije release-a

- [ ] [ti] Uptime alarm na `/up` radi (test: zaustaviti `app` na minut); pregled Coolify notifikacija.
- [ ] [ti] Sedmična provjera: `deploy:check`, audit particije za sljedeći mjesec, backup posljednji uspješan, `horizon:status`, disk/RAM servera.
- [ ] [ti] Prvi pilot: 1 do 3 ambulante, sintetički pa stvarni podaci tek nakon pravne revizije i restore drilla; edukacija osoblja.
- [ ] [ti] Povratne informacije: kanal (email/Telegram), evidencija prijava grešaka, prioritizacija.
- [ ] [ja-kod] Ispravke iz pilota; `CHANGELOG.md`; kandidat za sljedeći korak: ADR-0014 nadogradnja stacka, Sentry, `USER www-data`.
- [ ] [3.strana] Advokat: revizija nakon pilota; plan naplate (Stripe/PayPal webhook tajne, nije aktivirano).
