# Kriteriji isporuke

## Podjela rada na četiri samostalna workstreama

Svaki workstream ima zaseban ownera, granu ili radni direktorij i navedene fajlove. U zajednički branch se integriše nakon usaglašavanja ugovora. Svaki agent radi jednu karticu po sesiji, ne preuzima fajlove drugog workstreama i otvara pitanje prije proširenja scopea.

| Workstream | Fajlovi i granica rada | Kartice | Isporuka i integracijski uslov |
|---|---|---|---|
| 1. Temelj, identitet i izolacija | `platform/database/migrations/`, `platform/app/Models/`, `platform/app/Support/Tenancy/`, `platform/app/Policies/`, `platform/tests/Feature/` i odgovarajući segmenti `db/schema.sql`. Bez UI-ja i vanjskih integracija. | VS-001, VS-002 | Mapiranje stare šeme i tenant dokaz. Ugovor modela potvrđen prije workstreama 2. |
| 2. Ordinacijski tok | `platform/app/Filament/Practice/`, `platform/app/Domain/Clinical/`, `Scheduling/`, `Preventive/`, `Inventory/`, `Billing/` i njihovi testovi. Koristi potvrđeni model workstreama 1. | VS-003, VS-004, VS-005, VS-008 | Prolazi booking konkurentnost, potpis i utrošak. Dogovoreni domain events za workstream 3. |
| 3. Portal, javni API i teren | `platform/app/Http/Controllers/Portal/`, `Public/`, `platform/routes/api.php`, `portal.php`, `mobile/lib/` i ugovorni testovi. Ne mijenja klinički izvorni zapis. | VS-006, VS-007, VS-009 | OpenAPI i Laravel rute usaglašeni. Contract test sa workstreamom 2 za objavu i rezervaciju. |
| 4. Institucije i dodatni adapteri | `platform/app/Domain/Governance/`, `Integrators/`, institucijski paneli u `platform/app/Filament/` i pripadajući testovi. Komora/CPD, regulatorni izvještaji, fiskalni adapter i AI nacrti. Svaka vanjska integracija ostaje u sandboxu dok se ne odobri ugovor. | VS-010, VS-011, VS-012, VS-013 | Verzije šifarnika i payload projekcije potvrđene. Sandbox i ručna potvrda za AI. |

VS-000 je zajednička lokalna osnova. Jedan integrator održava matricu kompatibilnosti modela, domain eventa, OpenAPI verzije i DB migracija. Promjene koje zahvataju granicu dva workstreama prvo se dogovaraju kroz ugovor u contracts/integration.md, pa se mogu isporučiti odvojeno. Sigurnost, booking transakcija, consent, RLS i audit odluke ne delegiraju se izvan odgovarajućeg pregleda prema AGENTS.md i ustavu.

## Prije početka implementacije

- [ ] Kartica ima scenario, autorizaciju, podatke, audit, acceptance i migraciju.
- [ ] Poznate razlike između šeme, koda i ugovora imaju vlasnika i slijed popravki.
- [ ] Potvrđeni su prioritet i opseg paketa.

## Prije pilota

- [ ] Testovi prolaze kroz Filament i API, uključujući napad sa tuđim ID-om i DB provjeru bez zaobilaženja RLS-a.
- [ ] Prolaze konkurentni booking, nepromjenjivost potpisa i append-only audit.
- [ ] OTP, opoziv granta, hitni telefon i QR provjereni su kroz normalne korisničke ulaze.
- [ ] Lokacija vlasnika i životinje, anamneza, token i signed URL izostavljeni su iz aplikacijskih logova.
- [ ] Sintetički scenario koristi dvije ordinacije, jednu zajedničku životinju i razdvojene kliničke zapise.
- [ ] Pint, PHPStan, PHPUnit i schema drift imaju zabilježen ishod. Restore i migracija probani su na sintetičkoj kopiji.
- [ ] Potvrđeni su opseg pilot ordinacija, mjerenja i odgovorna osoba za prijavu incidenta.

## Prije aktivacije dodatnog modula

- [ ] Karenca ima potvrđen katalog i test s nepoznatom verzijom pravila.
- [ ] Offline provjera uključuje opozvan uređaj, dupli paket i nedostatak zalihe.
- [ ] AI obrada ima odobrenu svrhu, dobavljača, rok čuvanja i ručnu potvrdu kliničara.
- [ ] Institucijska integracija ima dokaz ovlaštenja, testne podatke, odobrenu projekciju, nadležnog primaoca i postupak ispravke.
- [ ] Fiskalni adapter ima sandbox dokaz i postupak provjere nakon timeouta.
