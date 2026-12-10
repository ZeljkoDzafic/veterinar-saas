# Ugovori i kompatibilnost

Ovo su zahtjevi za buduće ugovore. Javni API iz 001 ostaje polazna tačka. Ugovorni test usklađuje OpenAPI, Laravel rute, PWA i Flutter prije objave i evidentira kompatibilne alias rute.

| Površina | Ulaz / izlaz | Semantika |
|---|---|---|
| Direktorijum i hitno | Javni kontakt, javni podaci ordinacije, status dostupnosti | Telefon prije prijave. Status ne izlaže predmete drugih korisnika. Lokacijski ulaz se obrađuje prolazno i izuzima iz logova i tracea. |
| OTP i portal | Namjenski izazov, potvrda, autentifikovan pristup objavi | Rok i rate limit obavezni. Jednokratna potrošnja. Ujednačen odgovor koji ne otkriva postojanje naloga. |
| Booking | Organizacija iz validirane javne reference, usluga, interval i klijentski idempotency ključ | Potvrđeno tek nakon rezervacije svih resursa. Sukob vraća stabilan kod greške. |
| Dijeljenje i QR | Aktivni grant ili ograničen certifikacijski token, minimalni odgovor | Direktan ID i globalni identitet ne daju klinički pristup. Pri opozivu blokirati nove zahtjeve i ponovnu izradu URL-a. |
| `POST /api/v1/field/sync` | Autentifikovan uređaj, verzija ugovora, operacije sa UUID-om, tipom, osnovnom verzijom i vremenom | Ishod po operaciji: primljeno, već obrađeno, konflikt, odbijeno ili pokušaj kasnije. Isti UUID s drugim sadržajem je konflikt. Server računa stvarni ishod; paket nije automatski potpis. |
| Interni outbox | ID događaja, organizacija, tip, verzija ugovora, referenca entiteta, korelacija | Ponovna dostava je dopuštena. Obrada mora provjeriti aktuelno pravo i stanje prije posljedice. Stabilni ključevi po događaju i primaocu. |
| Regulatorni adapter | Verzija pravila, jurisdikcija, vrsta prijave, minimalna polja i poslovni ključ | Zasebni ishodi pripremljeno, poslano, potvrđeno, odbijeno i potrebna provjera. Razdvojiti tehnički retry od odbijanja sadržaja. Pri neizvjesnoj isporuci provjeriti status prije ponovnog slanja. |
| Fiskalni adapter | Fiksni snimak računa, jurisdikcija, poslovni ključ | Autentifikovati povratni kanal, bitne iznose i referencu. Ponovljena potvrda ne izdaje drugi račun. |

Prije registracije ugovora za vanjski servis zabilježiti vlasnika, verziju, autentifikaciju, listu dozvoljenih polja, timeout, politiku retryja, ograničenja i sandbox dokaz. Operativni logovi čuvaju tehnički status bez tokena, potpisanih URL-ova, simptoma ili tačnih koordinata.
