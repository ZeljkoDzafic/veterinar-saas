# Pravne stranice: šta je gdje, šta čeka advokata, kako uključiti LEGAL_REVIEWED

> Preporuka za ljudski pregled, ne pravni savjet i ne konačan zaključak. Tekstovi su NACRT. Struktura i inventar obrade slijede `/PRAVNI-PAKET-2026-12.md` (odjeljci 4 do 8). Ništa ovdje nije pregledao advokat.

## 1. Šta je gdje

| Stranica | URL (isti u svih šest proizvoda) | Šta prikazuje |
|---|---|---|
| Uslovi korištenja | `/uslovi-koristenja` | tekst iz `platform/lang/*/legal.php` (`pages.terms`) |
| Politika privatnosti | `/politika-privatnosti` | tekst + tabela obrade (`inventory.rows`) + podobrađivači generisani iz konfiguracije |
| Politika kolačića | `/politika-kolacica` | tabela generisana iz stvarno korištenih kolačića (`App\Support\Legal\Cookies`) |
| Obrada podataka (DPA/obavijest o obradi) | `/obrada-podataka` | javna obavijest o ulozi obrađivača, mjere, podobrađivači (nije potpisan ugovor) |
| Pravne informacije | `/pravne-informacije` | podaci o izdavaocu iz `LEGAL_COMPANY_*` |
| Zahtjev za podatke | `/zahtjev-podataka` | uputa + e-mail forma koja šalje na `LEGAL_PRIVACY_EMAIL` |

Kod: `config/legal.php`, `App\Support\Legal\{LegalPages,Subprocessors,Cookies}`, `App\Http\Controllers\Public\LegalPageController`, Blade komponente `<x-legal.document>` i `<x-legal.links>`, view `public/legal/show.blade.php`, stil `public/brand/legal.css`, testovi `tests/Feature/LegalPagesTest.php`.

Linkovi: podnožje javnog sajta (`x-site.footer`), imenika, vlasničkog portala i uskih javnih stranica; pri registraciji vlasnika (`/moj-portal/registracija`) obavezna kvačica uz linkove na uslove i politiku privatnosti.

## 2. Jezici

`sr` (kanonski, ekavica, latinica; "termin"), `bs`, `hr`, `en`, `sr-Cyrl`. Samo `sr` je pisan ručno. `en` je strojni prijevod; `bs`, `hr` i `sr-Cyrl` su izvedeni (zamjena riječi, transliteracija) i **nisu jezički pregledani**. Svaki fajl na vrhu nosi komentar "STROJNI PRIJEVOD". Test provjerava da svi lokali imaju iste ključeve.

## 3. Zastavica LEGAL_REVIEWED

`config('legal.reviewed')` / `LEGAL_REVIEWED` (zadano `false`).

- `false`: svaka pravna stranica prikazuje baner "Nacrt dokumenta, nije pravno pregledan" i `<meta name="robots" content="noindex,follow">`; stranice nisu u sitemap-u (`/imenik/sitemap.xml`); u produkciji oba admin panela (`/practice`, `/platform`) prikazuju upozorenje na vrhu sadržaja.
- `true`: baner, noindex i upozorenje nestaju; stranice ulaze u sitemap.
- Oznaka `[ČEKA PRAVNI PREGLED]` u tekstu ne zavisi od zastavice: uklanja se ručno iz `lang/*/legal.php` tek kad advokat potvrdi konkretnu klauzulu.

Uključivanje: tek poslije PISANOG odobrenja advokata postaviti `LEGAL_REVIEWED=true` u produkcijskom okruženju, ukloniti sve oznake `[ČEKA PRAVNI PREGLED]` koje je advokat potvrdio, osvježiti prevode i `config('legal.version')`.

## 4. Podaci o izdavaocu

`LEGAL_COMPANY_NAME`, `_ADDRESS`, `_ID` (JIB), `_VAT`, `_REGISTRATION`, `_REPRESENTATIVE`, `_EMAIL`, `_PHONE`, te `LEGAL_PRIVACY_EMAIL` (zahtjevi ispitanika, ispravke). Prazno polje se prikazuje kao `[POPUNITI]`. Zadane vrijednosti (Technetis s.p., adresa, JIB, e-pošta, telefon) preuzete su iz repoa Moj Zubar i NađiTermin; vlasnik ih potvrđuje prije objave `[PROVJERA]`. `LEGAL_PRIVACY_EMAIL` je zadano e-pošta firme.

## 5. Sadržaj iz konfiguracije

- **Podobrađivači** (`Subprocessors::active()`): hosting (`LEGAL_HOSTING_PROVIDERS`, zadano Hetzner i Cloudflare prema `docs/DEPLOY-COOLIFY-mojveterinar.md`), e-pošta (provajderi iz `config/mail_rotation.php` samo ako su uključeni i imaju host, korisnika, lozinku i from adresu; `testing` sandbox se ne navodi; pri `MAIL_MAILER=smtp` prepoznaje se host), Telegram/Viber/WhatsApp samo ako je flag uključen i postoje ključevi, Infobip (`SMS_DRIVER=infobip`), Firebase (`PUSH_ENABLED`), Anthropic (`AI_NOTE_DRAFT_ENABLED` + ključ), provajder plaćanja (`DEPOSITS_GATEWAY` različit od `null`), fiskalni organi (jurisdikcija uključena). `config/triage.php` navodi `TRIAGE_PROVIDER=openai`, ali kod ga ne koristi (samo pravila crvenih zastavica), pa OpenAI nije naveden.
- **Kolačići**: sesija (naziv i rok iz `session.*`), `XSRF-TOKEN`, `localStorage mv-theme`, PWA service worker keš. Nema analitike ni marketinga, zato nema banera nego samo informacije. Ako se uvede neesencijalan kolačić, treba dodati baner i evidenciju saglasnosti.
- **Rokovi**: samo oni iz koda (`privacy.deletion_grace_days`, `privacy.request_link_ttl_hours`, `privacy.request_row_retention_days`, `portal.lost_pets.public_days`, `messaging.link_token_ttl_minutes`, `mail_rotation.stats.retention_days`). Ostalo piše "prema propisima [ČEKA PRAVNI PREGLED]".

## 6. Evidencija pristanka

Repo nema tabelu za pristanak na uslove: `consents` (dijeljenje kartona) i `marketing_consents` imaju fiksne namjene. Da se ne duplira i ne dodaje tabela (RLS, `db/schema.sql`), pri registraciji vlasnika upisuje se append-only audit događaj `portal.legal_accepted` (`audit_logs`, RLS već postoji) sa `legal_version`, dokumentima i vremenom. Ako advokat traži posebnu tabelu, to je odluka za kasnije. Mobilna registracija (API) ne prikazuje ovu kvačicu; treba je dodati u Flutter aplikaciji prije objave u prodavnicama.

## 7. Zahtjevi ispitanika

Repo nema `data_requests`, ali ima tok `/vlasnik/zahtjev` (izvoz i brisanje naloga vlasnika, potvrda linkom). `/zahtjev-podataka` ga navodi kao brzi put, a ostale zahtjeve (pristup, ispravka, prigovor) šalje e-poštom na `LEGAL_PRIVACY_EMAIL` (red u bazi se ne upisuje). Bez `LEGAL_PRIVACY_EMAIL` forma se ne prikazuje.

## 8. Šta čeka advokata (sažetak; potpun spisak su oznake `[ČEKA PRAVNI PREGLED]` u tekstu)

1. Zakon o zaštiti ličnih podataka BiH "Sl. glasnik BiH" 12/25 naveden samo kao pretpostavka `[PROVJERA]` (stupanje na snagu, prestanak starog zakona, entitetski propisi).
2. Uloge (rukovalac/obrađivač/zajednički) za portal vlasnika i javni imenik; pravni osnov i izvor podataka za nepreuzete profile imenika, rok odgovora na ispravku/uklanjanje (interna pretpostavka `LEGAL_REQUEST_RESPONSE_DAYS`=30).
3. Rokovi čuvanja veterinarske dokumentacije i računovodstvenih dokumenata; audit zapisi nemaju definisan rok u kodu.
4. QR profil ljubimca: saglasnost vlasnika, kontrola vidljivosti telefona, rok tokena.
5. Maloljetni korisnici i saglasnost roditelja.
6. Mehanizam prenosa u SAD i potvrda lokacija svih podobrađivača (`[PROVJERA lokacije]`).
7. DPA (potpisan ugovor), mjere sigurnosti (puni opis), revizija, odgovornost, mjerodavno pravo, potrošačke odredbe (depoziti, paketi), DPO i predstavnik u EU, obavještavanje o povredi (72 h kao pretpostavka).
8. AI nacrt bilješke: paket dokumenata (D17) prije uključenja.
9. Jezičke verzije bs/hr/sr-Cyrl/en.
