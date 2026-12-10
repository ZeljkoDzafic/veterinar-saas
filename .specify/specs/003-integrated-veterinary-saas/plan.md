# Plan implementacije i puštanja

[Specifikacija](spec.md) · [Model](data-model.md) · [Backlog](tasks.md)

## Kako se 003 uklapa u postojeći rad

Ustav i pravila repoa su normativni. 001 zadržava domenske zahtjeve i javne ugovore. 002 razrađuje korisničko iskustvo. 003 određuje redoslijed isporuke i dodaje terenski i institucionalni opseg. Svaki zadatak mapira postojeći backlog prije dodjele.

Zadržati Laravel 12, PHP 8.4, Filament 4, PostgreSQL 17, Redis/Horizon, privatni S3-kompatibilni storage, Blade/Alpine PWA i Flutter klijent. `organizations` i `organization_id` ostaju osnova ordinacijskog tenanta. Koristiti postojeće Practice i Platform panele. Portal ostaje mobile-first klijent. Nove površine za komoru i ministarstvo imaju posebne granice autorizacije. Uvođenje novih produkcijskih panela, PostGIS-a ili pgvectora prolazi arhitekturnu odluku. Klinički modeli ne prelaze na globalno vlasništvo.

## Redoslijed isporuke

| Paket | Uslov za početak | Uslov za završetak |
|---|---|---|
| 0. Ponovljiv razvoj | Lokalni Compose i sintetička baza | Horizon i scheduler rade, čist migrate i CI se mogu ponoviti |
| 1. Ordinacijski pilot | Dokazana izolacija, mapiranje stvarne šeme | Prijem, termin, SOAP, vakcinacija i nacrt računa prolaze kroz normalne ulaze |
| 2. Portal i javni kanali | Ispravni identiteti, autorizacija i potpis | Objavljeni sažetak, OTP, opoziv, QR i hitni kontakt prolaze ugovorne testove |
| 3. Operativa i teren | Audit i ledger; odobren katalog karence | Idempotentna primjena i sync, pregled konflikata, karenca potvrđena od veterinara |
| 4. Institucije i kopilot | Odobrene pravne, tehničke i poslovne zavisnosti | Prvi ovlašteni sandbox ugovor, CPD test i AI potvrda u ručnom toku |

Fiskalni adapter, državni registar i kanali poruka dobijaju zasebnu odluku po jurisdikciji ili dobavljaču. Integracija ostaje isključena dok vlasnik procesa ne potvrdi ugovor i sandbox dokaz. Uspješan račun u pilotu označava nacrt odnosno evidentiranu naplatu prema demonstracijskom opsegu. Sedmice iz koncepta služe za grubo planiranje. Procjena slijedi potvrđene zavisnosti.

## Zatečeno i prepreke

- Migracije trenutno kreiraju tenant-scoped `owners` i `animals`, dok `animal_identities` referencira `animals`. Ciljni raspored je opisan u modelu.
- Migracija koristi `audit_logs`, `consents` i RLS postavke s tenant kontekstom. Potrebni su verifikacija pokrivenosti, fail-closed testovi i usklađivanje s kanonskim nazivima i pravilima.
- Filament obrazac termina direktno kreira zapis. Siguran put potvrde mora biti transakcioni servis sa rezervacijama.
- Portal OTP send/verify su deklarisani unutar grupe `auth:sanctum`. Ruta za `emergency/{id}` deklarisana je prije `emergency/nearby`. Potrebni su ugovorni testovi stvarnog routera.
- CI referencira SQL snapshot kojeg nema u radnom stablu. Obnoviti reproducibilan drift gate prije promjene šeme.
- Pravne obaveze, ovlaštene institucije, katalog bolesti, AMR pravila i uslovi prijema nisu utvrđeni ovim dokumentom. Za svaku jurisdikciju evidentirati službeni izvor, datum primjene, svrhu, polja, čuvanje, primaoca, dokaz prijema i odgovornu osobu.

## Izvršenje i verifikacija

Koristiti zasebnu testnu bazu i aplikacijsku DB ulogu bez SUPERUSER/BYPASSRLS. Testirati UI i API ulaze, direktni RLS, paralelne transakcije, greške adaptera i retry nakon prekida. Aplikacija i queue jobovi postavljaju i čiste potvrđen tenant kontekst. Outbox se piše u transakciji izvora i dostavlja poslije commita. Primaoci i projekcije imaju poslovni ključ za deduplikaciju. Metrike i greške koriste tehničke identifikatore i sigurnu klasifikaciju.

Pratiti [release checklistu](checklists/release.md). Kvar tenant izolacije, potpisa, rezervacije ili privatnosti blokira pilot. Za migraciju s postojećim zapisima probati oporavak na sintetičkoj kopiji i pripremiti povrat na kompatibilnu verziju aplikacije prije preusmjeravanja upisa.
