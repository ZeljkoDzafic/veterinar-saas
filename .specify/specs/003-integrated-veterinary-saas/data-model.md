# Ciljni logički model i migracija

Imena novih entiteta su prijedlozi za implementaciju. Fizičke tipove i indekse potvrditi iz postojećih Laravel migracija. Zadržati postojeće primarne ključeve kroz tranziciju. Vanjski identifikator i offline UUID nisu dokaz ovlaštenja.

| Granica | Entiteti i odnosi | Invarijante |
|---|---|---|
| Identitet | `owners`, `animal_identities`, `animal_identifiers`, `animal_ownership_history` | Globalni identitet, ograničena pretraga. Identifikator uključuje vrstu oznake i izdavaoca. Vremenske veze čuvaju historiju. Lokacija vlasnika i životinje nije pohranjena kao koordinata. |
| Ordinacija | `organization_animal_records`, `organization_owner_links`, članstvo, lokacija | Jedan aktivan karton po organizaciji i životinji. Napomene i poslovni podaci ostaju u ordinaciji. Tenant FKs moraju spriječiti vezivanje tuđeg zapisa. |
| Klinički | `encounters`, `clinical_records`, `vaccinations`, `documents` | Referenca na tenant karton, potpisana verzija je nepromjenjiva, ispravka čuva historiju. Dokument privatno uz provjeru pristupa i malware statusa. |
| Raspored | `appointments`, `resource_reservations` i izvor pravila usluge | Intervali [početak, kraj) u UTC. PostgreSQL garantuje izostanak preklapanja aktivnih rezervacija istog resursa. Čuvati vremensku zonu lokacije za prikaz. |
| Portal | `consent_grants`, definisana starateljstva i objavljene projekcije | Identitet, izvor, primalac, kategorije, svrha, početak, istek i opoziv. Odvojene dozvole za izdavanje i verifikaciju QR potvrde. |
| Utrošak i naplata | `inventory_batches`, `inventory_movements`, `invoices` i stavke | Izdatak vezan za lot i izvor; ledger i stanje u istoj transakciji. Per-tenant poslovni ključevi sprečavaju dvostruki utrošak i račun. Valuta i jedinična cijena su snimak pri obračunu. |
| Gazdinstvo | `holdings`, članstvo životinje u stadu, primjene terapije, verzije karence | Obuhvat gazdinstva i identifikatori određeni jurisdikcijom. Zapis karence navodi lijek, vrstu, namjenu, potvrđene parametre i verziju pravila. |
| Offline | registracija uređaja, dodjele paketa, `field_sync_operations` | Jedinstven UUID u granici organizacije i uređaja, hash zahtjeva, osnovna verzija i trajni ishod. Opoziv blokira sync i obnovu paketa. |
| Komora | licenca, izdavalac, status, `cpd_events`, `cpd_records` | Prirodni ključ licence je izdavalac i broj; prisustvo ima jedinstven ključ učesnik i događaj. Bodovi i odluka o licenci imaju različite zapise. |
| Ministarstvo | verzije pravila i šifarnika, regulatorni predmet, isporuka i potvrda | Evidentirati osnov, jurisdikciju, verziju izvora i odobrenu projekciju. Izvještaji imaju kontrolu malih grupa i zabranu preciznih koordinata vlasnika i životinje. |
| Audit i događaji | `access_audit_logs`, namjenski outbox, evidencija isporuke | Audit append-only u bazi, bez sadržaja kliničke bilješke i tajni. Outbox nije spremište kopija kliničkog kartona. |

## Migracija iz postojeće šeme

1. Evidentirati trenutne FK-ove, broj zapisa, uloge i RLS, geografska polja te tokove Filamenta, seedera i jobova. Reprodukovati stanje na sintetičkim podacima. Zamrznuti širenje zastarjelog modela.
2. Dodati ciljnu granicu kartona i mape starih identifikatora. Privremeni fizički nazivi omogućavaju tranziciju dok stari `owners` i `animal_identities` postoje. Uključiti izričite tenant veze i RLS odmah pri kreiranju.
3. Backfill raditi deterministički po organizaciji. Automatsko spajanje dozvoliti samo prema već potvrđenim vezama. Kolizije i nejasne oznake idu u red za provjeru. Brojati mapirane, neriješene i odbačene reference bez privatnih sadržaja u logovima. Ne prenositi koordinate vlasnika ili životinje.
4. Prevezati dijelove aplikacije uz provjeru usklađenosti podataka. Ako obje šeme primaju upis u tranziciji, upis je atomaran i ponovljiv. Provjeriti FK-ove, potpisane zapise, RLS pod opterećenjem, jobove i restore.
5. Preusmjeriti upis tek poslije uspješnog suhog prolaza. Stare strukture ukloniti zasebnom migracijom nakon potvrđenog oporavka i roka kompatibilnosti. Spriječiti ponovni upis koordinata. Migracije i SQL snapshot ažurirati zajedno.
