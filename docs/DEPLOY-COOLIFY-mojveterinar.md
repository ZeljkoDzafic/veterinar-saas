# Deploy: Moj Veterinar (mojveterinar.net) na Hetzner + Coolify + Cloudflare

> Preporuka za ljudski pregled, ne definitivan zaključak. Ovaj proizvod **nikad nije deployovan**; postupak je sastavljen iz koda i `docs/DEPLOYMENT.md`, a nije izvršen na živom Coolify-ju. Sve označeno kao **PRETPOSTAVKA** treba provjeriti pri izvršenju (Coolify UI se mijenja između verzija).
>
> Povezano: `docs/DEPLOYMENT.md` (release gate, DB role), `docs/CHANNELS.md` (kanali), `docs/RELEASE-CHECKLIST.md`, `platform/.env.production.example`, `scripts/smoke.sh`.

## 0. Rizici specifični za ovaj proizvod (pročitati prvo)

| # | Rizik | Šta uraditi |
|---|---|---|
| 1 | Migracija `0028_01_01_000025_emergency_public_token_and_drop_owner_coordinates` **nepovratno briše** `owners.latitude/longitude/geocode_expires_at/geocode_status` (namjerno, pravilo 6: koordinate se ne čuvaju). `down()` vraća samo prazne kolone. | Na PRAZNOJ bazi nije bitno. Ako se ikad deployuje nad bazom sa podacima: `pg_dump` PRIJE `migrate`, a odluku potvrditi. Rollback koda ne vraća šemu. |
| 2 | **Tri DB role** (`veterinar` vlasnik seme, `veterinar_app` runtime, `veterinar_system` NOLOGIN BYPASSRLS). Ako aplikacija radi kao superuser/vlasnik, RLS se tiho zaobilazi. | `DB_USERNAME=veterinar_app`; `DB_MIGRATION_*` je vlasnik. `deploy:check` hvata grešku. Ne preskakati. |
| 3 | **MFA osoblja ide email kodom.** Bez ispravnog SMTP-a niko iz osoblja (ni platform admin) se ne može prijaviti; `MAIL_MAILER=log` upisuje kod u log. | SMTP provjeriti PRIJE prvog logina (§5, korak 2). |
| 4 | **OTP prijava vlasnika (portal `/moj-portal/prijava` i mobilna) ne radi dok nije uključen bar jedan kanal.** Svi kanali su zadano isključeni (Telegram, Viber, WhatsApp, SMS). | Namjerno. Osoblje i javni dijelovi (imenik, hitni tok) rade bez kanala. Uključiti kanal po `docs/CHANNELS.md` (Telegram je najjednostavniji) ili `OTP_EMAIL_ENABLED=true`. |
| 5 | `APP_TIMEZONE` mora biti `UTC` (`config/app.php` default je `Europe/Sarajevo`, `.env.example` takođe). Prikaz ide kroz `APP_DISPLAY_TIMEZONE`. | Postaviti u Coolify env; `deploy:check` provjerava stanje. Samo 2 pojave `timestampTz` u migracijama: stvarni tip kolona termina provjeriti u stagingu prije oslanjanja na UTC. |
| 6 | `APP_KEY`: nema `keys:reencrypt` komande u ovom repou. Promjena ključa poslije podataka = nečitljiva šifrovana polja. | Generisati jednom, sačuvati u password manageru odvojeno od backupa, ne mijenjati. |
| 7 | Access log filter koordinata **nije aktivan**: zastarjeli `platform/docker/Caddyfile` (pisan za php-fpm) je uklonjen iz repoa, a zadani Caddyfile FrankenPHP slike ne piše access log. Zadani Caddyfile FrankenPHP slike ne piše access log. Aplikacija ionako odbija `lat/lng` u query stringu sa 422. | Ne uključivati Coolify/Traefik access log bez filtera query stringa. Ako se uključi, filtrirati `lat/lng/lon/latitude/longitude` i `Authorization/Cookie`. (Povezano: Cloudflare logovi.) |
| 8 | Hitni brojevi u `config/emergency.php` su NEPOTVRĐENI po državi. | Vlasnik potvrđuje prije javnog puštanja (`RELEASE-CHECKLIST.md` §C). |
| 9 | Kontejneri rade kao **root** (kao i u ostalim proizvodima na Coolify-ju; FrankenPHP slika). Samo `storage` i `bootstrap/cache` se `chown`-uju na `www-data`. | Poznato ograničenje, ne mijenjano u ovom PR-u (nije testirano bez Docker daemona). Prijedlog za kasnije: `setcap` + `USER www-data`. |
| 10 | `/horizon` u produkciji nema gate (Horizon dozvoljava pristup samo u `local`), pa je 403 svima. Stanje queue-a: `php artisan horizon:status` i logovi. | Namjerno sigurno; ne dodavati gate bez pregleda. |
| 11 | Sentry paket nije instaliran (`sentry/sentry-laravel` nije u `composer.json`). | Monitoring = uptime + logovi (§8) dok se ne doda posebnim PR-om. |

## 1. Pretpostavke o infrastrukturi

- Hetzner server sa Coolify-jem već postoji (isti kao za servisnaknjiga/vozacka: **PRETPOSTAVKA**, ne znam kapacitet). Preporučeno minimum 2 vCPU / 4 GB RAM + swap; build traži ~2 GB RAM, ClamAV ~1,5 GB RAM. Ako server već nosi druge proizvode, deployovati **jedan po jedan**.
- Repo: `github.com/ZeljkoDzafic/veterinar-saas`, grana `main`. GitHub Actions je blokiran billingom, pa **nema auto-deploya**: ručni "Deploy" u Coolify UI (ili webhook kad Actions proradi).
- Baza i Redis kao Coolify resursi u ISTOM projektu/environmentu kao aplikacija (PRETPOSTAVKA: Coolify "Connect To Predefined Network" za Postgres resurs).

## 2. Cloudflare DNS (prije Coolify domena)

1. Domen `mojveterinar.net` u Cloudflare nalogu, nameserveri kod registrara na Cloudflare.
2. Zapisi: `A @` → IP Hetzner servera, `A www` (ili CNAME na `@`), TTL Auto. **Proxy isključen (siva ikona, "DNS only")** do izdavanja certifikata (ACME HTTP-01 ne prolazi kroz proxy).
3. Mail DNS: SPF, DKIM i DMARC po uputi SMTP provajdera (bez ovoga MFA mailovi završavaju u spamu). Provajder nije izabran (otvorena odluka).
4. Poslije uspješnog certifikata (§6): uključiti proxy, SSL/TLS mod **Full (strict)**, "Always Use HTTPS", HSTS (po odluci), WAF/rate limiting pravilo za `/practice/login`, `/platform/login`, `/api/portal/auth/otp/*`, `/moj-portal/prijava`.
5. `trustProxies(at: '*')` je već u `bootstrap/app.php`, pa signed URL-ovi dobijaju `https://` iza Cloudflare + Traefik. Provjera u smoke testu (linkovi/redirect).

## 3. Coolify: baza i Redis

1. Novi Project "Moj Veterinar", environment `production`.
2. **PostgreSQL 17** resurs (PG 16 minimum zbog `GRANT ... WITH INHERIT FALSE`). Zabilježiti generisano ime baze, korisnika i lozinku (ne upisivati u repo). Uključiti **Scheduled Backup** (dnevno, S3 destinacija na ODVOJENOM nalogu; vidi §8).
3. **Redis 7** resurs; lozinka u `REDIS_PASSWORD`.
4. Ne uključivati "Public" pristup bazi.

## 4. DB uloge (jednom, PRIJE prvog deploya aplikacije)

`db/bootstrap.sql` koristi psql meta-komande (`\if`, `\gset`), pa se mora izvršiti kroz `psql`, kao superuser nad ISPRAVNOM bazom (ime koje je generisao Coolify). Skripta je idempotentna.

```bash
# Opcija A: sa računara koji ima psql i pristup bazi (npr. SSH tunel; PRETPOSTAVKA)
psql "$ADMIN_DATABASE_URL" -v app_password="$(openssl rand -hex 24)" -f db/bootstrap.sql

# Opcija B: kroz kontejner baze na serveru (naziv kontejnera iz `docker ps`; PRETPOSTAVKA)
docker exec -i <postgres-kontejner> psql -U <superuser> -d <baza> -v app_password="<lozinka>" -f - < db/bootstrap.sql
```

Lozinku iz `app_password` upisati u Coolify kao `DB_PASSWORD` (generisati bez `$` i ` #`). Rezultat: `veterinar_app` (LOGIN, NOSUPERUSER, NOBYPASSRLS) i `veterinar_system` (NOLOGIN, BYPASSRLS; `veterinar_app` je član bez nasljeđivanja).

**Vlasnička rola za migracije** (`DB_MIGRATION_USERNAME/PASSWORD`): ime `veterinar` nije tvrdo kodirano u migracijama. Najjednostavnije je koristiti korisnika koji je vlasnik baze/šeme (u Coolify-ju je to generisani korisnik; **PRETPOSTAVKA**, ujedno superuser). To je prihvatljivo SAMO za servis `migrate`; aplikacija nikad. Ako želiš strožu varijantu, napravi rolu `veterinar` (NOSUPERUSER, CREATEROLE nije nužan) i prebaci vlasništvo nad bazom/šemom; PG15+ traži da ta rola ima `CREATE` na šemi `public` (`ALTER SCHEMA public OWNER TO veterinar`).

## 5. Coolify: aplikacija

1. New Resource → Application → GitHub repo (privatni: Coolify GitHub App ili deploy key; **PRETPOSTAVKA**), grana `main`.
2. **Build Pack = Docker Compose**, **Base Directory = `/`**, **Docker Compose Location = `/docker-compose.prod.yml`**. Pogrešan Base Directory daje `COPY ... not found`.
3. Servisi iz compose-a: `migrate` (jednokratni), `app` (FrankenPHP :80), `worker` (Horizon), `scheduler` (`schedule:work`), `veterinar-clamav`. **Domen se dodjeljuje samo servisu `app`**, u obliku `https://mojveterinar.net,https://www.mojveterinar.net` (sa šemom, bez kose crte). Domen na worker/scheduler daje `no available server`.
4. Environment Variables: kopirati `platform/.env.production.example` i popuniti. Minimum za prvi start: `APP_KEY`, `APP_URL`, `APP_TIMEZONE=UTC`, `DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD`, `DB_MIGRATION_USERNAME/PASSWORD`, `REDIS_*`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`, `SESSION_SECURE_COOKIE=true`, `STAFF_MFA_REQUIRED=true`, `MAIL_*` (SMTP), `FILESYSTEM_DISK` + `AWS_*` (ili `local`). Svi kanali, push, fiskalizacija i AI ostaju isključeni.
   - Novi `APP_KEY`: `docker run --rm <slika> php artisan key:generate --show` ili `php -r 'echo "base64:".base64_encode(random_bytes(32));'`. Sačuvati u password manageru.
   - Ostaviti prazno "Post-deployment command": migraciju izvršava servis `migrate`.
5. **Persistent storage**: named volume `app-storage` (`/app/storage`) je definisan u compose-u; ako je `FILESYSTEM_DISK=local`, uključuje se u backup. Boot log je u `/app/storage/logs/boot.log`.
6. Mreža: Postgres i Redis resursi na istoj Docker mreži (Coolify "Connect To Predefined Network"), inače `could not translate host name`.
7. Deploy. Redoslijed koji compose sam izvodi: `migrate` (`migrate --force --database=pgsql_migration`) → `app` (preflight env, čekanje baze, `storage:link`, `config/event/route/view:cache`, `filament:cache-components`, `filament:assets`) → `worker` i `scheduler` (čekaju da je `app` healthy).

## 6. TLS

Dok je Cloudflare "DNS only", Traefik izdaje Let's Encrypt certifikat pri prvom zahtjevu. Provjeriti `https://mojveterinar.net/up`. Tek tada uključiti Cloudflare proxy (§2.4). Ako certifikat ne prolazi: DNS mora pokazivati na server, port 80 otvoren u Hetzner firewallu (80/443 svima, 22 samo sa dozvoljenih adresa).

## 7. Poslije prvog deploya (redom)

Komande se izvršavaju kroz Coolify "Terminal" na servisu `app` (**PRETPOSTAVKA** da je Terminal dostupan) ili `docker exec`.

```bash
# 1) Seed osnovnih podataka (BEZ demo podataka). NIKAD `php artisan db:seed` bez --class:
#    DatabaseSeeder poziva UserSeeder/OrganizationSeeder/ClinicMvpDemoSeeder (demo nalog sa poznatom lozinkom).
php artisan db:seed --class='Database\Seeders\CountrySeeder'  --database=pgsql_migration --force
php artisan db:seed --class='Database\Seeders\RoleSeeder'     --database=pgsql_migration --force
php artisan db:seed --class='Database\Seeders\SpeciesSeeder'  --database=pgsql_migration --force
php artisan db:seed --class='Database\Seeders\VaccineSeeder'  --database=pgsql_migration --force
# (ServiceSeeder zavisi od demo organizacije: NE pokretati.)

# 2) Prvi platform admin (nema komande/seedera bez demo podataka; PRETPOSTAVKA: ručno kroz tinker).
#    Prije toga provjeriti SMTP (MFA kod ide mailom). Lozinku unijeti interaktivno, ne u shell historiju.
php artisan tinker
#   >>> $u = \App\Models\User::create(['first_name'=>'Ime','last_name'=>'Prezime','email'=>'<tvoj-email>','password'=>\Hash::make('<jaka-lozinka>'),'status'=>'active','email_verified_at'=>now()]);
#   >>> $u->roles()->syncWithoutDetaching([\App\Models\Role::where('key','platform_admin')->first()->id => ['organization_id'=>null]]);
#   (provjeriti polja modela User prije izvršenja; UserSeeder je referenca)

# 3) Audit particije (scheduler ih održava, ali prvi put ručno)
php artisan audit:partitions

# 4) Release gate: MORA proći kao veterinar_app
php artisan deploy:check
```

`deploy:check` mora vratiti izlazni kod 0. Ako pada na `database_role`/`system_role`: `DB_USERNAME` nije `veterinar_app` ili bootstrap nije izvršen nad pravom bazom.

Ako se mijenjaju env varijable: Coolify redeploy (config cache se gradi pri startu). `php artisan queue:restart` / restart `worker` servisa poslije izmjene koda ili kanala.

### Smoke test

```bash
scripts/smoke.sh https://mojveterinar.net
```

Provjerava `/up`, glavnu stranicu, imenik + sitemap + robots, hitne javne API rute, login ambulante/platforme/vlasnika, PWA manifest, odbijanje koordinata u URL-u, sigurnosna zaglavlja, HTTPS redirect i Secure kolačiće. Ručno dodatno: prijava osoblja (MFA mail stiže), kreiranje probne organizacije sa SINTETIČKIM podacima, upload priloga (ClamAV skenira), queue (Horizon `running`), brisanje probnih podataka. Lokacija bez radnog vremena je namjerno nevidljiva u pretrazi.

## 8. Backup, monitoring, logovi

- **Baza**: Coolify Scheduled Backup (dnevno ili češće) → S3 na odvojenom nalogu; alternativa `pg_dump` cron (**PRETPOSTAVKA**, nije napisan skript). **Restore drill najmanje jednom prije pravih podataka**. Poseban `pg_dump` ručno prije svake destruktivne migracije (§0.1).
- **Prilozi**: `FILESYSTEM_DISK=s3` sa verzionisanjem bucketa; ako je `local`, backup volumena `app-storage`.
- **Uptime**: eksterni monitor (UptimeRobot / Better Stack / Uptime Kuma; izbor otvoren) na `https://mojveterinar.net/up` svakih 1–5 min, alarm na email/telefon. Healthcheck kontejnera sam po sebi ne budi nikoga.
- **Logovi**: `LOG_CHANNEL=stderr` (Coolify prikazuje i rotira Docker logove; retencija zavisi od Docker `log-opts` na serveru, **PRETPOSTAVKA** da ih treba ograničiti, npr. `max-size=10m`, `max-file=5`). `storage/logs/boot.log` raste samo pri bootu. Retencija audit tabele: vidi `AUDIT_RETENTION_MONTHS` (prazno = zauvijek; pravna odluka).
- **Pad schedulera** tiho zaustavlja podsjetnike i kreiranje mjesečnih audit particija: `deploy:check` pada ako particija za sljedeći mjesec fali. Provjeravati sedmično dok nema alarma.

## 9. Rollback plan

1. Kod: u Coolify "Deployments" ponovo deployovati prethodni commit/sliku. Šema se NE vraća automatski; migracije su aditivne osim `0028` (§0.1).
2. Ako je pala migracija: novi `app` se ne podiže (`depends_on: service_completed_successfully`), stari ostaje; ispraviti i ponoviti.
3. Ako je potrebno vratiti podatke: restore iz `pg_dump`-a/Coolify backupa u NOVU bazu, pa prebaciti `DB_*`; ne restore-ovati preko žive baze bez zaustavljanja `worker`/`scheduler`.
4. Hitno gašenje: Cloudflare "Under Attack"/pauza DNS-a ili stop servisa `app` (`worker`/`scheduler` zaustaviti prvi da outbox ne šalje).

## 10. Poznate zamke prvog deploya (iz iskustva ostalih proizvoda)

| Simptom | Uzrok |
|---|---|
| `app is unhealthy` odmah | env ne stiže u kontejner (compose ima `env_file`); ili baza nedostupna (pogledati `boot.log`) |
| `permission denied for schema public` | PG15+: vlasnik/migracijska rola nema `CREATE` na `public` |
| prazan Traefik `Host()` | domen upisan bez `https://` |
| `no available server` | domen na pogrešnom servisu |
| lozinka skraćena | `$` ili ` #` u lozinci |
| 500 na Filament panelu bez CSS | `filament:assets` nije prošao (log `boot.log`); `public/css/filament` 404 |
| build pada na `ext-intl` | ne zaobilaziti `--ignore-platform-req` (vidi Dockerfile komentar) |

## 11. Šta NIJE provjereno

- Docker build slike i pokretanje stacka (Docker daemon nije bio dostupan pri pripremi; samo `docker compose config` je validiran).
- Coolify UI koraci i nazivi opcija, Hetzner kapacitet servera, S3 provajder (Hetzner Object Storage je pretpostavka).
- (uklonjeno) `platform/docker/Caddyfile` sa `php_fastcgi`/log filterom nije bio u upotrebi.
