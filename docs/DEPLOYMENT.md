# Deployment i release gate

> Preporuka za ljudski pregled, ne definitivan zaključak. Produkcija za Moj Veterinar (mojveterinar.net) **ne postoji**; ovaj dokument opisuje kapiju koju kod mora proći prije prvog deploya.

## Release gate: `php artisan deploy:check`

Komanda vraća izlazni kod 1 ako bilo koja provjera padne. Pokreće se u produkcijskom kontejneru poslije `migrate --force` i prije prebacivanja saobraćaja:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan deploy:check
```

| Provjera | Zahtjev |
|---|---|
| `app_key` | `APP_KEY` postavljen |
| `app_config` | u `production` je `APP_DEBUG=false` |
| `locale` | zadani jezik `sr` (srpska latinica), nikad ćirilica |
| `database_role` | DB rola nije SUPERUSER ni BYPASSRLS (inače se RLS zaobilazi) |
| `tenant_rls` | svaka tabela sa `organization_id` ima RLS |
| `audit_table` | tabela `audit_logs` postoji |
| `sanctum_expiry` | Sanctum tokeni ističu |
| `fiscalization` | fail-closed; jurisdikcija uključena samo uz certifikat i produkcijski mod |
| `redis` | dostupan ako se koristi za queue/cache/session |

**Poznato stanje (10. 12. 2026.):** gate **pada** dok se ne ispravi AUDIT-2026-12 nalaz S3 (`memberships`, `organization_locales` bez RLS) i dok aplikacija ne dobije ne-superuser DB rolu. To je namjerno: kod nije spreman za produkciju. Ne zaobilaziti gate.

## Okruženje
- Referenca: `platform/.env.production.example`. Tajne idu samo kroz secrets manager (Coolify), nikad u repo; CI pokreće gitleaks.
- `APP_TIMEZONE=UTC` u produkciji, `APP_LOCALE=sr`.
- Fiskalizacija: sve `FISCALIZATION_*_ENABLED` ostaju `false` dok vlasnik ne potvrdi sandbox i certifikat. Regulatorni zahtjevi po državi su NEPOTVRĐENI.
- Hitni brojevi u `config/emergency.php` su NEPOTVRĐENI; provjeriti po državi prije puštanja.

## Redoslijed izdanja
1. CI zelen (Pint, PHPStan, testovi, gitleaks).
2. Build slike, `migrate --force` (jednokratni servis u `docker-compose.prod.yml`).
3. `deploy:check` mora proći.
4. Smoke: `/up`, `/practice/login`, `/api/public/emergency-numbers`.
5. Rollback: prethodna slika; migracije su aditivne (destruktivne traže ADR).

## Poznata ograničenja
GitHub Actions možda ne radi (billing); lokalna verifikacija: Docker PHP 8.4 + PostgreSQL 17, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `php artisan test`.
