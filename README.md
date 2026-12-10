# Veterinar-SAAS

Regionalna multi-tenant SaaS platforma za veterinarske ordinacije i bolnice (BiH, Srbija, Hrvatska, Crna Gora, Sjeverna Makedonija, Slovenija).

## Arhitektura

- **Backend**: Laravel 12 (PHP 8.4) modularni monolit + Filament 4 panela
- **Baza**: PostgreSQL 17 sa RLS (Row Level Security)
- **Cache/Queue**: Redis 7 + Horizon
- **Storage**: S3-kompatibilan (MinIO za dev)
- **Containerizacija**: Docker + FrankenPHP (produkcija)
- **Frontend**: Blade + Alpine.js (web) + Flutter (mobile)

## Tri proizvoda

1. **Practice OS** - Klinički karton (SOAP, anestezija, kirurgija, hospitalizacija), vakcinacija, booking, resursi, inventar
2. **Vlasnički portal** - Istorija, saglasnosti, zakazivanje, vakcinalni certifikati, lijekovi
3. **Javni direktorijum/marketplace** - Pretraga po vrsti životinje, usluzi, lokaciji, hitna pomoć

## Spec Kit

[Specifikacija integrisanog veterinarskog SaaS-a](.specify/specs/003-integrated-veterinary-saas/spec.md) povezuje postojeće specifikacije 001 i 002 s planom pilota, terenskim radom i institucionalnim integracijama.

## Brzo pokretanje (Development)

```bash
# Kloniraj repo
git clone <repo-url>
cd veterinar-saas

# Pokreni Docker
docker compose up -d

# Instaliraj zavisnosti
docker compose exec app composer install

# Generiši APP_KEY
docker compose exec app php artisan key:generate

# Pokreni migracije
docker compose exec app php artisan migrate --seed

# Pristupi aplikaciji
# Web: http://localhost:8080
# Horizon: http://localhost:8080/horizon
# Mailpit: http://localhost:18025
```

## Struktura repoa

```
veterinar-saas/
├── platform/                 # Laravel aplikacija
│   ├── app/
│   │   ├── Domain/           # Domenski moduli
│   │   ├── Filament/         # Filament paneli (Platform + Practice)
│   │   ├── Http/             # Kontroleri, middleware, requesti
│   │   ├── Models/           # Eloquent modeli
│   │   ├── Services/         # Domenski servisi
│   │   ├── Jobs/             # Queue jobovi
│   │   └── Notifications/    # Notifikacije
│   ├── database/
│   │   ├── migrations/       # 13+ sekcija migracija
│   │   └── seeders/
│   ├── routes/
│   │   ├── api.php           # Javni API (/public/*)
│   │   ├── web.php
│   │   ├── portal.php        # Vlasnički portal
│   │   └── console.php       # Artisan komande
│   ├── docker/               # Docker konfiguracija
│   └── config/               # Laravel config fajlovi
├── mobile/                   # Flutter aplikacija
├── .specify/specs/           # Specifikacije i zadaci
├── docs/                     # Dokumentacija
├── docker-compose.yml        # Development
├── docker-compose.prod.yml   # Production
└── .github/workflows/        # CI/CD
```

## Ključne karakteristike

### Multi-tenancy sa RLS
- Svaki tenant (organizacija) ima potpuno izolovane podatke
- Row Level Security politike na bazi garantuju izolaciju
- Global scope u Laravelu + RLS u PostgreSQL

### Klinički karton (Append-only)
- SOAP, anestezija, kirurgija, hospitalizacija - nepromjenjivi nakon potpisivanja
- Korekcije kroz nove verzije sa `supersedes_id`
- Kriptografski potpis svakog zapisa

### Vakcinacija
- Protokoli po vrsti/pasmini (konfigurabilni)
- Automatski podsjetnici (push, email, SMS, WhatsApp)
- Certifikati sa QR kodovima (PDF generisanje)

### Raspored i hitna pomoć
- Multi-resursno booking (veterinar + prostorija + anesteziolog)
- Isključivanje dvostrukog bookinga (advisory locks + DB constraints)
- 24/7 dežurna smjena sa geo-rutiranjem
- AI trijaža sa red-flag praviliima

### Inventar
- Batch praćenje sa istekom
- CRI kalkulator (kg-based doziranje)
- Kontrolirane supstance (dvostruka verifikacija)

### Fiskalizacija (4 jurisdikcije)
- FBIH, RS, Srbija, Sjeverna Makedonija
- Fail-closed pristup
- QR kodovi na računima

### Saglasnosti (Consent)
- Granularne namjene (klinički zapis, vakcinacije, lijekovi, lab, naplata, marketing)
- Cross-tenant pristup samo uz aktivan consent_grant
- Append-only audit log

## Jezici

Podržani jezici (lokalizacija): **bs, sr, sr-Cyrl, hr, sl, mk, en**

## Testiranje

```bash
# Pokreni sve testove
docker compose exec app php artisan test

# Sa filterom
docker compose exec app php artisan test --filter=AppointmentTest

# Sa coverage
docker compose exec app php artisan test --coverage
```

## Code Quality

```bash
# Formatiranje (Pint)
docker compose exec app vendor/bin/pint

# Provjera formata
docker compose exec app vendor/bin/pint --test

# Statička analiza (PHPStan)
docker compose exec app vendor/bin/phpstan analyse
```

## Deployment

```bash
# Production build
docker compose -f docker-compose.prod.yml up -d --build

# Provjera deploymenta
docker compose -f docker-compose.prod.yml exec app php artisan deploy:check
```

## Konfiguracija (Environment)

Kopiraj `.env.example` u `.env` i popuni:

```bash
APP_NAME=Veterinar-SAAS
APP_ENV=production
APP_DEBUG=false
APP_URL=https://veterinar-saas.example

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=veterinar_saas
DB_USERNAME=veterinar
DB_PASSWORD=secret

REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=secret

MINIO_ENDPOINT=https://minio.example.com
MINIO_ACCESS_KEY=minio
MINIO_SECRET_KEY=minio123
MINIO_BUCKET=veterinar-saas

MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=noreply@veterinar-saas.example

# Fiskalizacija certifikati (base64 encoded)
FISCALIZATION_FBI_CERT=...
FISCALIZATION_FBI_KEY=...
FISCALIZATION_FBI_CA_CERT=...
```

## Dokumentacija

- `.specify/specs/001-core-platform/` - Core platform specifikacije
- `.specify/specs/002-practice-experience/` - UX specifikacije
- `.specify/memory/constitution.md` - 8 ustavnih principa
- `docs/architecture/adr/` - Architecture Decision Records
- `docs/security/SECURITY-PRIVACY.md` - Sigurnost i privatnost
- `docs/agents/RECIPES.md` - Obrasci za razvoj

## Licenca

Proprietary - Veterinar-SAAS Team