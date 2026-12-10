# ADR-0015: Stvarni naziv audit tabele (`audit_logs`) i ispravka pravila 3 u AGENTS.md

- Status: **PRIJEDLOG** (čeka odobrenje čovjeka; ovo je preporuka za ljudski pregled, ne definitivan zaključak)
- Datum: 10. 12. 2026.
- Zadatak: N14 (`docs/AUDIT-2026-12.md`), A-13
- Povezano: `AGENTS.md` pravilo 3 i tabela "Struktura repoa", Ustav §4, ADR-0013

## Kontekst
`AGENTS.md` pravilo 3 zabranjuje `UPDATE`/`DELETE` nad tabelom `access_audit_logs`. Takva tabela **ne postoji**: append-only revizijski trag je tabela `audit_logs` (migracija `0016`, ojačana u `0018`/`0027`, particionisana mjesečno u `0032`). `consent_audit_log` je druga, zasebna append-only tabela (istorija saglasnosti). Pravilo koje imenuje nepostojeću tabelu agentu ne daje ništa za provjeru, a dokument tvrdi i da je audit "particionisan", što je do A-13 bilo netačno.

Stanje koje kod stvarno garantuje (test `AuditPartitioningTest`, `AuditTrailTest`, `deploy:check`):
- BEFORE UPDATE OR DELETE trigger i BEFORE TRUNCATE trigger na `audit_logs` i na svakoj particiji;
- aplikaciona rola nema `UPDATE`/`DELETE`/`TRUNCATE` na `audit_logs`, a nema nikakve privilegije na particijama;
- RLS (FORCE): čitanje samo za tekuću organizaciju, INSERT za tekuću organizaciju ili platformske događaje (`organization_id IS NULL`), i INSERT vlasnika portala za vlastitu ambulantu.

## Prijedlog izmjene (tekst za AGENTS.md, NE primjenjuje se dok čovjek ne odobri)
Pravilo 3 u novom obliku:

> 3. Nikad ne piši `UPDATE`, `DELETE` ni `TRUNCATE` nad `audit_logs` (revizijski trag) ni nad `consent_audit_log` (istorija saglasnosti) — append-only je ustavna obaveza (§4), i baza to blokira trigerima i oduzetim privilegijama. `audit_logs` je particionisan po mjesecu; nove particije pravi `php artisan audit:partitions`, a retencija nikad ne briše (samo detach, uz pravnu odluku o roku).

Ostale izmjene u istom dokumentu: u tabeli "Struktura repoa" za `database/migrations/` i `db/schema.sql` ostaje isti opis; `db/schema.sql` se generiše skriptom `scripts/dump-schema.sh` i provjerava jobom `schema-drift`.

## Posljedice
- Pravilo postaje provjerljivo (`grep -R "access_audit_logs"` više ne vraća ništa u dokumentaciji koja opisuje kod).
- Nikakva izmjena koda nije potrebna; ADR samo usklađuje tekst sa stanjem.
- `constitution.md` ne dira ovaj ADR; ako Ustav §4 koristi naziv `access_audit_logs`, to je odluka vlasnika Ustava.
