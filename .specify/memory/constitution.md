# Ustav Veterinar-SAAS

Ovaj dokument definiše osam nepromjenjivih principa koji upravljaju razvojem, arhitekturom i operacijama Veterinar-SAAS platforme. Svi agenti, ljudski programeri i donosioci odluka **MORAJU** poštovati ove principe bez izuzetka. Nema derogacija, "pragmatičnih" opravdanja niti retroaktivnih ispravaka.

---

## §1 — Sigurnost pacijenta (životinje) i clinical governance

Nijedna funkcionalnost ne smije predstavljati AI ili automatski izlaz kao veterinarsku dijagnozu, terapijski plan ili lekarske upute. Svaka klinička odluka **MORA** biti potvrđena licenciranim veterinarem. AI trijaža, scribing ili decision support su isključivo **asistencija** — izlaz se označava kao "AI generisano, nevalidirano", nudi se veterinaru za potvrdu/ispravku i nikad ne ide direktno u klinički zapis bez ljudskog pregleda. Crvene zastavice (npr. anafilaksija, GDV, hitni stanja) uvijek nude neposredan kontakt s veterinarnom hitnom službom i telefon brojevima.

## §2 — Pristup podacima i saglasnost (consent)

Vlasnik životinje (owner) ima punu kontrolu nad podacima svoje životinje. Pristup kliničkom zapisu druge ordinacije **NIKAD** nije automatski — ide isključivo preko aktivnog, granularnog, vremenski ograničenog i opozivljivog `consent_grant` kojeg izdaje vlasnik. Ordinacija ne može čitati zapis druge ordinacije bez važećeg grant-a. Povlačenje saglasnosti ne briše dokumentaciju koju ordinacija zakonski mora čuvati.

## §3 — Multi-tenant izolacija (tenant isolation)

Svaki tenant (ordinacija/bolnica) ima potpuno izolirane podatke. Globalni identiteti (`users`, `animal_identities`, `providers` — veterinari) su platformski, ali **svi klinički, operativni i komercijalni podaci pripadaju tenantu** (`organization_id` je obavezan na svim tenant-owned tabelama). Cross-tenant čitanje je moguće samo uz aktivan `consent_grant`. Laravel global scope **NIJE** zamjena za policy niti za RLS — RLS je jedina tvrd garancija. Svaki acceptance test nove funkcionalnosti mora dokazivati izolaciju (tenant A ne vidi tenant B).

## §4 — Nepromjenjivost kliničkog zapisa i audit

Potpisan klinički zapis (SOAP bilješka, anestezija protokol, kirurški zapis, hospitalizacija) **SE NE MIJENJA**. Korekcija je **novi zapis** sa `supersedes_id`, autorom, razlogom i vremenom. `access_audit_logs` je **append-only** — nikad `UPDATE` niti `DELETE`. Baza to blokira `BEFORE UPDATE OR DELETE` triggerom. Logovi (aplikacijski) ne smiju sadržavati anamnezu, simptome, token niti signed URL — audit log nije isto što i aplikacioni log.

## §5 — Booking i resursi: nikad dvostruka rezervacija

Termin se **NE POTVRĐUJE** bez rezervacije **SVIH obaveznih resursa** (veterinar, prostorija/room, oprema, anesteziolog ako je potreban). Sistem ne smije potvrditi booking ako bilo koji obavezni resurs nije dostupan. PostgreSQL `EXCLUDE USING gist` nad `appointment_resources` i `provider_busy_intervals` štiti interval. Ustav §5 je apsolutan — race condition u bookingu je klasa sigurnosne greške.

## §6 — Lokacija i geoprivatnost

Koordinate lokacije (`latitude`, `longitude` na `locations`) su javni podatak izveden iz javne adrese ordinacije i trajno se persistuju radi geo pretrage. **Koordinate vlasnika/životinje su tranzijentni ulaz u pretragu** — koriste se samo u trenutku upita, nikad se ne persistuju, ne loguju, ne traju u trace atributima. To je primjena principa "najmanja potrebna količina podataka".

## §7 — Nema treninga modela na zdravstvenim podacima

Bez zasebne pravne osnove i eksplicitnog programa (etiketnog odbora, saglasnost vlasnika, anonimizacija, DPIA) **NIJEDAN** model se ne treni na kliničkim podacima životinja. AI scribing, trijaža, decision support koriste isključivo inference na trenutnom upitu — podaci ne ostaju u modelu, ne fine-tunaju se, ne indeksiraju se za budući trening.

## §8 — Definition of Done za svaku funkcionalnost

Prije nego se piše **bilo kakav kod**, svaka funkcionalnost **MORA** imati sve šest stavki dokumentovanu u specifikaciji (`.specify/specs/`):

1. **Scenario** — ko, šta, zašto, pod kojim uslovima.
2. **Pravilo autorizacije** — koja uloga, koji `Permission`, koji `Purpose`, koja policy klasa.
3. **Model podataka** — nove tabele/kolone, RLS politike, indeksi, migracija.
4. **Audit događaj** — šta se upisuje u `access_audit_logs`, sa kojim `Purpose` i kontekstom.
5. **Acceptance test** — izvršiv test koji puca ako funkcionalnost ne radi (ne opis, nego test).
6. **Plan migracije** — ime migracije, `db/schema.sql` u istom commitu, rollback plan.

Ako nešto od ovih šest fali — **prvo se dopuni specifikacija, pa se onda piše kod**. Ne popunjavaj rupu pretpostavkom.

---

**Verzija:** 1.0  
**Datum:** 2026-12-06  
**Status:** Aktivna — nadglasava sve ostale dokumente.