# AGENTS.md

Ovo je jedini kanonski izvor pravila za AI agente u ovom repou. Ostali fajlovi (CLAUDE.md, .github/copilot-instructions.md) su pointeri i ne sadrže pravila.

## Šta je ovaj projekat

**Veterinar-SAAS** je regionalna, multi-tenant SaaS platforma za veterinarske ordinacije i bolnice (BiH i region: Srbija, Hrvatska, Crna Gora, Sjeverna Makedonija, Slovenija). Tri proizvoda:
1. **Practice OS** — klinički karton (SOAP, anestezija, kirurgija, hospitalizacija), vakcinacija, booking, resursi, inventar
2. **Vlasnički portal** — istorija, saglasnosti, zakazivanje, vakcinalni certifikati, lijekovi
3. **Javni direktorijum/marketplace** — pretraga po vrsti životinje, usluzi, lokaciji, hitna pomoć

Stack (zaključan, ne mijenjati bez novog ADR-a):
- **Backend:** Laravel 12 (PHP 8.4) modularni monolit + **Filament 4** za oba admin panela, PostgreSQL 17, Redis, S3-kompatibilan storage, Docker/FrankenPHP, Horizon
- **Klijenti:** javni web (Blade + Alpine) + **PWA** i **Flutter** mobilna aplikacija — oba nad istim javnim API-jem

Najvažnija arhitekturna činjenica: vlasnik ima jedan globalni identitet (`owners`), životinja ima jedan globalni identitet (`animal_identities`), ali klinički zapis je vlasništvo ordinacije (`organization_animal_records` i sve tenant-owned kliničke tabele). Cross-tenant čitanje tog zapisa od strane druge ordinacije ide samo uz aktivan `consent_grant` — nikad automatski po globalnom identitetu.

## Struktura repoa

Repo je monorepo: **`platform/`** je Laravel aplikacija, **`mobile/`** je Flutter klijent, a dokumentacija i specifikacije ostaju u root-u.

| Putanja | Sadržaj |
|---|---|
| `mobile/` | Flutter vlasnička aplikacija (direktorijum + hitna pomoć nad javnim `/public/*` API-jem). Vlastiti `README.md`; platformske foldere generiše `flutter create .`, nisu u repou. |
| `app/Domain/*` | Domenski moduli sa servisnim kodom i testovima: Identity, Tenancy, ClientPatient, Clinical, Preventive, Hospitalization, Scheduling, Marketplace, Documents, Directory, Emergency, Availability, Billing (+ `Fiscalization`/`Gateway`), Inventory, Consent. `app/Support/Authorization/*` (AccessEvaluator — role/permission/purpose formula) i `app/Policies/*` nose pristupnu logiku; `app/Support/Audit/*` automatski auditira čitanje osjetljivih modela. |
| `app/Filament/{Platform,Practice}/*` | Filament 4 resursi — cijeli klinički karton (SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija), vlasnici/životinje, raspored, provider/lokacija administracija, platform panel. Testirani kroz stvaran HTTP/Livewire put. |
| `app/Http/Controllers/*` | Javni JSON endpointi (`Public/*`), vlasnički portal (auth/OTP, consent, export), platni callback i messaging opt-in webhookovi (`Webhooks/*`), ICS kalendarski feed. |
| `database/migrations/` | Izvor istine za šemu baze (ADR-0013). Migracije u 13+ sekcija: ekstenzije/tipovi, identitet/tenancy, availability, resursi, vlasnici/životinje, klinički, scheduling/emergency, sharing/consent, direktorijum/marketplace, komercijalno, notifikacije/dokumenti, audit (particionisano), indeksi, RLS, inventar. |
| `db/schema.sql` | Pregledni DDL snapshot istog stanja; nikad izvor istine, uvijek mijenjan zajedno sa migracijom. |
| `.specify/specs/001-core-platform/` | `spec.md` (zahtjevi), `plan.md`, `data-model.md`, `tasks.md` (backlog), `contracts/openapi.yaml`, `quickstart.md`. |
| `.specify/specs/002-practice-experience/` | Korisničko iskustvo ordinacije i vlasnika (kalendar, termini, dashboard, naplata UI, online booking, portal, **prevodivost panela**). `plan.md` § "Paralelni rad više agenata" je obavezni protokol kad više alata/agenata radi istovremeno. |
| `.specify/memory/constitution.md` | 8 ustavnih principa — normativni, nadglasavaju sve ostalo. |
| `docs/product/` | Vizija, roadmap, profili veterinara, dežurstva/zatvaranja, direktorijum/geo, jezici, vakcinacija, hospitalizacija. |
| `docs/architecture/adr/` | Architecture Decision Records — zašto je sistem oblikovan baš tako; prihvaćen ADR se ne mijenja, samo zamjenjuje. |
| `docs/security/SECURITY-PRIVACY.md` | Model pristupa, consent, audit, retention, AI sigurnost. |
| `docs/agents/RECIPES.md` | Kopiraj-zalijepi obrasci za repetitivne poslove (migracija, policy, Filament resurs, javni endpoint, vremenski interval, audit event, schema sync). |
| `docs/TESTING.md` | Obavezan test minimum po vrsti koda, tenant-isolation gate, property-based testovi intervala, CI gate tabela. Pročitaj prije pisanja testa. |
| `tests/Unit/`, `tests/Feature/` | PHPUnit test suites (`phpunit.xml`); ovdje ide i obavezan tenant-isolation suite. |
| `routes/api.php`, `routes/web.php`, `routes/portal-web.php` (vlasnički web portal `/moj-portal`, ADR-0018), `routes/console.php` | HTTP ulazne tačke; javni `/public/*` endpointi nemaju auth middleware po dizajnu. |

## Pravila koja se ne smiju prekršiti

1. Nikad ne predstavljaj AI izlaz kao veterinarsku dijagnozu — kliničku odluku potvrđuje licencirani veterinarian (Ustav §1).
2. Svaki tenant-scoped upit mora imati `organization_id`; Laravel global scope NIJE zamjena za policy ni za RLS — global scope se lako zaobiđe, RLS ne (ADR-0007).
3. Nikad ne piši `UPDATE` ili `DELETE` nad `access_audit_logs` — append-only je ustavna obaveza (§4), i baza to blokira `BEFORE UPDATE OR DELETE` trigerom.
4. Potpisan klinički zapis (SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija) se ne mijenja — nova verzija sa `supersedes_id`, autorom, razlogom i vremenom (Ustav §4).
5. Termin se ne potvrđuje bez rezervacije svih obaveznih resursa (veterinarian, prostorija, anesteziolog ako surgery, oprema) — sistem ne smije potvrditi booking ako bilo koji obavezni resurs nije dostupan (Ustav §5, ADR-0003).
6. Koordinate vlasnika/životinje se ne persistuju i ne loguju — ni u bazu, ni u log, ni u trace atribute (ADR-0009, Ustav §6).
7. Logovi ne smiju sadržavati anamnezu, opis simptoma, token ni signed URL — audit log nije isto što i aplikacioni log.
8. Hitni kontakt ne smije biti za prijavom — telefon se prikazuje prije bilo kakvog booking koraka, bez izuzetka (Ustav §1, §8).
9. Zatvaranje ordinacije nikad tiho ne otkazuje potvrđene termine — pogođeni termini traže eksplicitnu akciju, ne silent cancel.
10. Samo sintetički podaci u razvoju i stagingu — nikad produkcijski podaci vlasnika/životinja.
11. Nema treninga modela na zdravstvenim podacima — bez zasebne pravne osnove i eksplicitnog programa (Ustav §7).
12. Migracije su izvor istine; `db/schema.sql` je snapshot i mijenja se zajedno sa migracijom, jer CI (job `database`) upoređuje oba i puca na drift (ADR-0013).

## Obavezni checklist za svaku funkcionalnost

Iz `constitution.md` §8 — svaka funkcionalnost mora imati svih šest, prije nego se piše kod:

- [ ] Scenario
- [ ] Pravilo autorizacije
- [ ] Model podataka
- [ ] Audit događaj
- [ ] Acceptance test
- [ ] Plan migracije

Ako nešto od ovih šest fali, **prvo se dopuni specifikacija u `.specify/specs/`, pa se onda piše kod.** Ne popunjavaj rupu pretpostavkom.

Za svaku funkcionalnost koja dodaje ili mijenja tenant-scoped tabelu, acceptance test mora uključiti dokaz da tenant A ne može čitati ni mijenjati podatke tenanta B (Ustav §3) — ovo je pojedinačni test, ne opšta izjava u opisu PR-a.

## Komande

Sve komande koje treba PHP/Composer/artisan runtime izvršavaju se kroz `docker compose exec app ...` (servis `app`, FrankenPHP, definisan u `docker-compose.yml`) — **pokreću se iz root-a repoa**, ne iz `platform/`; radni direktorij u kontejneru je `/app`, na koji je bind-mountan `./platform`.

| Komanda | Šta radi |
|---|---|
| `docker compose up -d` | Podiže `app`, `worker` (Horizon), `scheduler`, `postgres`, `redis`, `minio`, `mailpit`, `clamav`. |
| `docker compose exec app composer install` | Instalira PHP zavisnosti. |
| `docker compose exec app php artisan key:generate` | Generiše `APP_KEY`. |
| `docker compose exec app php artisan migrate` | Pokreće migracije (`--seed` za demo podatke). |
| `docker compose exec app vendor/bin/pint` | Formatira kod po Laravel presetu (`pint.json`). |
| `docker compose exec app vendor/bin/pint --test` | Provjerava format bez izmjene fajlova — ovo pokreće CI. |
| `docker compose exec app vendor/bin/phpstan analyse` | Statička analiza, Larastan level max (`phpstan.neon`). |
| `docker compose exec app php artisan test` | Puni test suite (`phpunit.xml`, Unit + Feature). |
| `docker compose exec app php artisan test --filter=NazivTesta` | Pojedinačan test ili grupa testova. |
| `docker compose exec app php artisan horizon` | Queue worker sa Horizon dashboardom (isto što `worker` servis pokreće automatski). |
| `php artisan deploy:check` | **Produkcija.** Release gate: DB rola bez SUPERUSER/BYPASSRLS, RLS na svih tabela (uz živu fail-closed provjeru), audit particije, Redis, APP_* konfiguracija. |

## Model routing — koji posao ide na koji model

Ovo nije pitanje troška nego sigurnosti. Tiho cross-tenant curenje je klasa greške koju slabiji model napravi bez ikakvog signala.

| Posao | Model | Zašto |
|---|---|---|
| migracije iz gotovog DDL-a u `db/schema.sql` | jeftiniji | mehanička transformacija, CI hvata drift |
| Filament resursi, forme, tabele, akcije | jeftiniji | ponovljiv obrazac, greška je vidljiva u UI-u |
| DTO-i, enumi, value objekti | jeftiniji | tipovi, PHPStan hvata |
| factory i seeder sa sintetičkim podacima | jeftiniji | nema pristupa pravim podacima |
| testovi iz već napisanih acceptance kriterija | jeftiniji | kriterij je specifikacija, ne odluka |
| markdown, prevodi, OpenAPI shape | jeftiniji | tekst, review je lak |
| refaktor bez promjene ponašanja | jeftiniji | testovi su mreža |
| Policy klase i authz pravila | jak | greška je tiha i sigurnosna |
| tenant izolacija i RLS politike | jak | ustav §3, nepromjenjiv zahtjev |
| booking transakcija i exclusion constraint logika | jak | race condition, ustav §5 |
| consent grant/revoke i purpose check | jak | ustav §2, pravna posljedica |
| AI trijaža, red-flag pravila, hitno rutiranje | jak | ustav §1, sigurnost pacijenta |
| sve što dira `access_audit_logs` | jak | ustav §4, append-only |
| izmjena bilo kojeg ADR-a ili `constitution.md` | jak | normativni dokumenti |

### Ako radiš na jeftinijem modelu

- Radi jedan task iz `tasks.md` po sesiji — ne pokušavaj više odjednom.
- Ne izlazi iz fajlova/domena navedenih uz taj task; ako posao prirodno vodi u Policy, RLS, booking transakciju ili `access_audit_logs`, stani — to je posao za jak model.
- Ne mijenjaj `constitution.md` ni bilo koji ADR, ni pod izgovorom "sitne ispravke teksta pravila".
- Pokreni verify komandu (Pint, PHPStan, testovi) prije nego kažeš da je gotovo.
- Ako nedostaje informacija u task kartici ili spec dokumentu — stani i pitaj, ne pretpostavljaj.

## Kako se radi task

1. Nađi task u `.specify/specs/001-core-platform/tasks.md` ili `.specify/specs/002-practice-experience/tasks.md`.
2. Provjeri odgovarajući spec dio (`spec.md`, `data-model.md`, `contracts/openapi.yaml`) za detalje koje kartica referencira.
3. Ako `docs/agents/RECIPES.md` ima recept za tu vrstu posla (nova tabela, policy, Filament resurs, javni endpoint, vremenski interval, audit event, schema sync), pratiš njegov obrazac.
4. Pokreni verify komande (Pint, PHPStan, `php artisan test`, po potrebi schema drift provjeru).
5. Označi task `[x]` u `tasks.md` tek kad verify prođe.

## Gdje NE smiješ pisati

- `db/schema.sql` — samo zajedno sa odgovarajućom migracijom, nikad samostalno.
- `.specify/memory/constitution.md` — nikad bez eksplicitnog zahtjeva čovjeka.
- Prihvaćen ADR u `docs/architecture/adr/` — ne mijenja se retroaktivno; nova odluka ide u novi ADR koji referencira stari.
- `.env` — nikad ne commituj (već u `.gitignore`); tajne idu kroz secrets manager, ne u repo.

## Jezik

Dokumentacija je na bosanskom jeziku (latinica). Kod, identifikatori, nazivi klasa/tabela/kolona su na engleskom. Korisnički tekstovi (UI, notifikacije, javni sadržaj) su lokalizovani: bs, sr, hr, sl, mk, en, sr-Cyrl.