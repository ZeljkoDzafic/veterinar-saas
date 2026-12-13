# ADR-0022: Registar životinja i mikročip (granica prema trećoj strani, upozorenje umjesto blokade)

- Status: **PRIJEDLOG** (implementirano u grani `feat/d01-e02-e04-e05`; ovo je preporuka za ljudski pregled, ne definitivan zaključak). Stvarni registar, ugovor i regulativa nisu odlučeni.
- Datum: 13. 12. 2026.
- Zadatak: E-05, nastavak D-04
- Povezano: D-04 (čip 15 cifara, prijenos vlasništva), spec 006 (QR profil, izgubljeni ljubimci), ADR-0007 (RLS), TG (grupacija: nema kliničkog čitanja preko granice tenanta).

## Kontekst
Nacionalni registri životinja i baze mikročipova (po državi, često dvije paralelne) i njihove integracije nisu odabrani; ne znamo koji registar važi za koju državu, uslove razmjene podataka ni postoji li API. Kod ne smije glumiti da registar postoji.

## Odluka
1. **`AnimalRegistryGateway`** (pretraga po ISO 11784/11785 broju, prijava vlasništva ili promjene, verifikacija) sa jedinim postojećim `NullRegistryGateway`: FAIL-CLOSED (nikad mrežni poziv, pretraga vraća `unavailable` a ne "nije pronađeno", prijava i verifikacija bacaju). Kroz granicu idu samo broj čipa, vrsta promjene i datum, nikad ime, kontakt ni adresa vlasnika. `config/registry.php` nema drugi `driver`.
2. **Prijenos vlasništva** (`AnimalChartService::transferOwnership`, već audituje `animal.ownership_transferred`) sada pokušava prijavu registru preko `AnimalRegistryService`; bez registra se u audit upisuje `animal.registry_report_skipped` (bez broja čipa), tj. ambulanta zna da je prijava ručni korak, a ne da je poslana.
3. **Kontrolni zbir se NE provjerava.** Broj ISO 11784/11785 od 15 cifara (3 cifre države ili proizvođača + 12 cifara) nema standardnu kontrolnu cifru; CRC je dio prenosa na transponderu, ne broja. Provjera formata ostaje: tačno 15 cifara, razmaci i crtice se tolerišu.
4. **Duplikat čipa je upozorenje, ne blokada.** Migracija `0110_01_01_000003` UKLANJA globalnu UNIQUE vezu `animals_microchip_unique` (iz migracije 0005): protivrječila je odluci iz D-04 (jedinstvenost među ambulantama nije nametnuta), kroz grešku unosa otkrivala je jednoj ambulanti da DRUGA ambulanta ima isti čip (curenje preko RLS granice) i blokirala je legitiman upis životinje koja je promijenila ambulantu ili čip unesen dvaput greškom. Indeks `animals_microchip_index` ostaje. Upozorenje u formi (`MicrochipLookup`) javlja koliko životinja u ovoj ambulanti ima čip i, za grupaciju, naziv, tip i grad sestrinske jedinice koja ga ima; nikad životinju, vlasnika ni karton.
5. **Pretraga po čipu u panelu** (lista životinja): puni zapisi samo iz TEKUĆE ambulante (RLS); za ambulantu u grupaciji samo naziv sestrinske jedinice (uski `SystemContext` EXISTS upit). Samostalna ambulanta ne dobija ništa izvan sebe. Ostale ambulante nikad.
6. **Javni "pronađen ljubimac"**: `POST /api/public/lost-pets/lookup` (čip u tijelu, ne u URL-u, 10/min) odgovara allow-listom iz izgubljenih ljubimaca, samo za AKTIVNE prijave, bez vlasnika, koordinata, ID-eva i čipa. Čip koji nije u aktivnoj prijavi daje isti 404 kao nepoznat: to NIJE javna pretraga registra niti otkriva da je životinja registrovana. Audit samo broj pogodaka.

## Posljedice i otvorena pitanja (odluka / treća strana)
- ODLUKA: koji registar i za koju državu, pravni osnov i ugovor za razmjenu (ZZPL/GDPR, obrada čipa i vlasnika), obaveza prijave prijenosa po propisu (NEPOTVRĐENO), politika kad se isti čip pojavi kod dvije ambulante.
- TREĆA STRANA: nacionalni registar/čip baza, njihov API i potvrde; adapter implementira `AnimalRegistryGateway` kad se odabere.
- Postojeći podaci: ako se u nekoj bazi već nakupe duplikati nakon uklanjanja ograničenja, `down()` migracije neće moći vratiti UNIQUE dok se ne riješe.
