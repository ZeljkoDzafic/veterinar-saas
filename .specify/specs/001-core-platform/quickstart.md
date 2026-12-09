# Quickstart: Veterinar-SAAS Development Environment

## Preduslovi

- Docker Desktop / Docker Engine + Docker Compose v2
- Git
- Make (opcionalno, za skraćene komande)

## Pokretanje development okruženja

```bash
# 1. Kloniraj repo
git clone <repo-url> veterinar-saas
cd veterinar-saas

# 2. Kopiraj environment template
cp .env.example .env

# 3. Podiži sve servise
docker compose up -d

# 4. Instaliraj PHP zavisnosti
docker compose exec app composer install

# 5. Generiši aplikacioni ključ
docker compose exec app php artisan key:generate

# 6. Pokreni migracije (sa seed podacima za development)
docker compose exec app php artisan migrate --seed

# 7. Provjeri da aplikacija radi
docker compose exec app php artisan --version
# Očekivano: Laravel Framework 12.x.x
```

## Servisi u Docker Compose

| Servis | Port | Opis |
|---|---|---|
| `app` | 8000 | Laravel (FrankenPHP) |
| `worker` | - | Horizon queue worker |
| `scheduler` | - | Laravel scheduler |
| `postgres` | 5432 | PostgreSQL 17 |
| `redis` | 6379 | Redis 7 |
| `minio` | 9000/9001 | S3-kompatibilan storage (console: 9001) |
| `mailpit` | 8025/1025 | Email testing (SMTP 1025, Web UI 8025) |
| `clamav` | 3310 | Antivirus scanner |

## Korisni URL-ovi (development)

- Aplikacija: http://localhost:8000
- MinIO Console: http://localhost:9001 (minio/minio123)
- Mailpit: http://localhost:8025
- Horizon Dashboard: http://localhost:8000/horizon (samo u developmentu)

## Development komande

```bash
# Logovi
docker compose logs -f app
docker compose logs -f worker

# Testovi
docker compose exec app php artisan test
docker compose exec app php artisan test --filter=NazivTesta

# Code quality
docker compose exec app vendor/bin/pint        # formatiraj
docker compose exec app vendor/bin/pint --test # provjeri format
docker compose exec app vendor/bin/phpstan analyse

# Baza podataka
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan db:show

# Horizon / Queue
docker compose exec app php artisan horizon
docker compose exec app php artisan queue:work

# Filament (practice panel)
# Prijava: email/lozinka postavljena u seederu
# Platform panel: /admin (platform_admin korisnici)

# Cache / Config
docker compose exec app php artisan config:clear
docker compose exec app php artisan cache:clear
docker compose exec app php artisan view:clear
```

## Struktura baze podataka

Glavne tabele (po agregatima):

```sql
-- Tenancy
organizations, locations, rooms, organization_memberships

-- Identity / Workforce
users, providers, provider_profiles, provider_licenses, provider_engagements, provider_education, provider_credentials

-- Client/Patient
owners, animal_identities, organization_animal_records, species, breeds, guardianships

-- Clinical
encounters, clinical_notes, anesthesia_records, surgery_records, hospitalization_records, hospitalization_progress_notes
allergies, medications, conditions, observations, treatment_plans, procedures

-- Preventive
vaccinations, deworming, preventive_treatments, vaccination_batches

-- Scheduling
services, appointments, appointment_resources, booking_requests, provider_busy_intervals, waitlist

-- Availability
location_opening_hours, engagement_schedules, location_closures, provider_absences, resource_blocks, emergency_duty_shifts

-- Emergency
emergency_routing_logs

-- Sharing
practice_relationships, consent_grants, access_audit_logs (partitioned)

-- Documents
documents, document_links

-- Commercial
price_items, invoices, payments, subscriptions, invoice_installments

-- Marketplace / Directory
public_profiles, reviews, sponsored_campaigns, location_geo, location_species, location_languages

-- Inventory
inventory_items, inventory_movements, suppliers, purchase_orders

-- Triage
triage_assessments
```

## Seed podaci (development)

`php artisan migrate --seed` kreira:

- 1 platform admin: `admin@veterinar-saas.test` / `password`
- 1 demo ordinacija: "Veterinarska ordinacija Demo" (Sarajevo)
- 1 vlasnik ordinacije: `owner@demo.test` / `password`
- 1 veterinarian: `vet@demo.test` / `password` (angazman u demo ordinaciji)
- 1 tehničar: `tech@demo.test` / `password`
- Vrste: CANINE, FELINE, EQUINE, BOVINE, AVIAN, REPTILE, SMALL_MAMMAL, EXOTIC
- Rase: najčešće rase za pse, mačke, konje
- Vakcinacijski protokoli (WSAVA/AAHA core)
- Javni praznici za BiH (FBiH/RS), Srbiju, Crnu Goru, Makedoniju, Sloveniju
- Lokacije: 1 lokacija sa 4 prostorije (exam, surgery, hospitalization, imaging)
- Usluge: consultation, vaccination, surgery, hospitalization, emergency, imaging

## Troubleshooting

### Port konflikti
Ako portovi 8000, 5432, 6379, 9000, 8025 nisu slobodni, promijeni `HOST_*_PORT` u `.env`:

```env
HOST_APP_PORT=8080
HOST_POSTGRES_PORT=5433
HOST_REDIS_PORT=6380
HOST_MINIO_PORT=9002
HOST_MAILPIT_PORT=8026
```

### Baza podataka ne pokrene
```bash
docker compose down -v  # briše volume-e → čista baza
docker compose up -d postgres
docker compose exec app php artisan migrate --seed
```

### MinIO bucket ne postoji
```bash
docker compose exec app php artisan storage:link
# Ili ručno u MinIO konzoli: kreiraj bucket `veterinar-saas`
```

### Permission denied (Linux/macOS)
```bash
sudo chown -R $USER:$USER platform/storage platform/bootstrap/cache
docker compose exec app chown -R www-data:www-data /app/storage /app/bootstrap/cache
```

## Environment varijable (ključne)

| Varijabla | Opis | Default |
|---|---|---|
| `APP_ENV` | `local` \| `staging` \| `production` | `local` |
| `APP_DEBUG` | Debug mode | `true` |
| `APP_KEY` | Laravel encryption key | generiše se |
| `DB_HOST` | PostgreSQL host | `postgres` |
| `DB_DATABASE` | Naziv baze | `veterinar_saas` |
| `DB_USERNAME` | DB user | `veterinar` |
| `DB_PASSWORD` | DB password | `secret` |
| `REDIS_HOST` | Redis host | `redis` |
| `MINIO_ENDPOINT` | MinIO endpoint | `http://minio:9000` |
| `MINIO_BUCKET` | Bucket name | `veterinar-saas` |
| `MINIO_ACCESS_KEY` | MinIO access key | `minio` |
| `MINIO_SECRET_KEY` | MinIO secret key | `minio123` |
| `MAIL_HOST` | SMTP host | `mailpit` |
| `MAIL_PORT` | SMTP port | `1025` |
| `CLAMAV_HOST` | ClamAV host | `clamav` |
| `CLAMAV_PORT` | ClamAV port | `3310` |

## CI/CD Pipeline (GitHub Actions)

`.github/workflows/ci.yml` pokreće na svakom push/PR:

1. **quality** — Pint, PHPStan (level max), PHPUnit
2. **database** — migracija u 2 baze + schema drift check (`db/schema.sql`)
3. **secrets** — gitleaks skeniranje

Deployment na staging/produkciju: `deploy.yml` preko Coolify webhook-a.

## Mobilna aplikacija (Flutter)

```bash
cd mobile
flutter pub get
flutter run
# ili za specifičan emulator/uređaj
flutter run -d <device_id>
```

Konfiguracija API baznog URL-a: `mobile/lib/config.dart` → `apiBaseUrl` (default `http://localhost:8000`).

## Dokumentacija

- Specifikacija: `.specify/specs/001-core-platform/spec.md`
- Data model: `.specify/specs/001-core-platform/data-model.md`
- Plan: `.specify/specs/001-core-platform/plan.md`
- Tasks: `.specify/specs/001-core-platform/tasks.md`
- Architecture: `docs/architecture/ARCHITECTURE.md`
- ADRs: `docs/architecture/adr/`
- Security: `docs/security/SECURITY-PRIVACY.md`
- Recipes: `docs/agents/RECIPES.md`