# Fiskalizacija Republike Srpske preko OFS uređaja (Moj Veterinar)

Ovo je tehnički opis pilot implementacije i preporuka za ljudski pregled, ne pravni ni poreski savjet i
ne konačan zaključak. **Implementacija nikad nije testirana na pravom OFS uređaju ni u sandboxu
Poreske uprave.** Svi testovi koriste lažni uređaj napravljen prema javnoj dokumentaciji
(https://api.ofs.ba, ažurirano 18.10.2025). Dokumentacija je pročitana 2026-12-14; provjeri je ponovo
prije puštanja u rad (OFS je ranije uveo obaveznost GTIN-a bez dugog roka).

Pozadina i izvori: `FISKALIZACIJA-RS-2026-12.md` (odjeljci 7, 8, 11) i `FISKALIZACIJA-FBIH-SRBIJA-2026-12.md`
u radnom direktoriju vlasnika. ADR: [ADR-0024](architecture/adr/ADR-0024-fiskalizacija-rs-ofs-outbox.md).
Prenos iz pilota (dental-saas, grana `feat/fiscal-ofs-rs`, `docs/FISCAL-PORT-GUIDE.md` tamo); specifičnosti ovog repoa su u odjeljku 10.

## 1. Šta je ispravljeno u odnosu na raniji skelet

| Ranije | Sada |
|---|---|
| Komentar: RS je "uređaj-orijentisan, ne centralni online servis" | Pogrešna premisa. RS ima centralni sistem Poreske uprave (SUF); račun izdaje ESIR (OFS P5 EFU: ESIR + L-PFR + bezbjednosni element). |
| Izmišljena putanja `/fiskalni-racun`, polja `fiscal_module_id`, `tax_label` iz env-a | Dokumentovani OFS API: `/api/attention`, `/api/status`, `POST /api/invoices`, `GET /api/invoices/request/{id}` |
| Poreska oznaka iz konfiguracije | Oznake isključivo iz `/api/status` (kratko keširano), nikad zakucane |
| HTTP poziv unutar DB transakcije dok je red fakture zaključan | Outbox: HTTP nikad u transakciji domena |
| Samo "prodaja"; bez refundacije/kopije | Sale, Refund, Copy, Training; refundacija/kopija se pozivaju na **broj fiskalnog računa** |
| FBiH: izmišljena putanja `/fiscal/receipts` | FBiH je fail-closed skelet: baca "not available", ništa ne šalje |
| Nema sačuvanog računa/QR/potpisa | `fiscal_receipts`: broj, brojač, potpis, verifikacioni URL, QR, vrijeme, poreske stavke, slika računa |

Raniji skelet (`FbiAdapter`, nepostojeći `RsAdapter`/`SerbiaAdapter`/`MkAdapter`, podrazumijevani endpointi `fiskalizacija.*`, `fiscalization_log` sa kompletnim zahtjevom) je uklonjen ili neutralisan (odjeljak 10). **Ključ `rs` u ovom repou znači Republiku Srpsku (zadržano zbog postojećih vrijednosti u bazi), a `serbia` je Srbija.**

## 2. Arhitektura

```
Naplata (CollectPaymentService)  ->  InvoiceService::markPaid
    mode off / nije RS  -> postojeći tok (FiscalizationRouter, external_device), nepromijenjen
    mode optional/required -> FiscalOutboxService::enqueueSale   [u transakciji domena, bez HTTP-a]
                              ProcessFiscalOutbox (job, afterCommit) ili fiscal:process (svake minute)
                                   FiscalOutboxProcessor
                                     OfsRsFiscalAdapter  (App\Support\Fiscal\Ofs)   <- FiscalAdapter interfejs
                                       OfsClient (HTTP: attention, status, invoices, invoices/request)
                                         OFS uređaj (lokalno) ili OFS Cloud (+ X-Teron-SerialNumber)
```

Zajednički paket bez ikakve veze sa domenom aplikacije: `app/Support/Fiscal/` (interfejs `FiscalAdapter`,
DTO-i, `OfsRsFiscalAdapter`, `OfsClient`, `FbihFiscalAdapter`, `FiscalAdapters`, `FiscalUrl`). Sve ostalo
je lijepak za Moj Veterinar (`app/Domain/Billing/Fiscalization/Ofs/`).

`FiscalAdapter` (jurisdikcija-neutralan): `issue`, `refund`, `copy`, `attention` (preflight + poreske
oznake), `reconcile` (razrješavanje nepoznatog ishoda po `RequestId`). Metode vraćaju normalizovan
`FiscalOutcome` (`fiscalized | rejected | unknown | retry`); izuzeci su samo za "nije dostupno" (FBiH) i
neispravnu konfiguraciju.

### Zastavice i režimi (semantika postojećih zastavica nije promijenjena)

- `fiscalization.jurisdictions.ba-srp.enabled` (env `FISCALIZATION_BA_SRP_ENABLED`, **zadano false**):
  platformski prekidac (kill switch). Dok je `false`, ništa se ne šalje uređaju (ni račun ni test veze);
  redovi ostaju u `pending` sa razlogom `disabled`.
- `fiscalization.external_device_fallback` i `FiscalMode`/`FiscalNotice`: ostaju. Obavijest "račun izdajte na
  vlastitom uređaju" nestaje samo kad je platformski prekidac uključen **i** organizacija ima mod
  `optional`/`required` u RS. Za FBiH obavijest ostaje uvijek (nema integracije).
- Mod po organizaciji (`fiscal_settings.mode`, Filament stranica "Fiskalizacija", samo vlasnik):
  - `off`: postojeći tok, ništa se ne šalje;
  - `optional`: faktura je plaćena odmah, fiskalizacija ide u pozadini i ponavlja se dok uređaj ne bude dostupan
    (zakon: najkasnije 5 dana od izdavanja, čl. 11; to prati ljudi, aplikacija nema alarm za 5 dana);
  - `required` (fail-closed): faktura ostaje `issued` ("čeka fiskalizaciju") dok uređaj ne vrati fiskalni račun,
    tek tada prelazi u `paid`. Poruka korisniku je jasna ("Račun čeka fiskalizaciju…").
  - Probni rad (`training_mode`): računi idu kao `Training`, nisu fiskalni promet, ne pune fiskalne kolone
    fakture, naplata se ne zadržava. U produkciji zabranjeno osim uz `FISCALIZATION_BA_SRP_ALLOW_TRAINING_IN_PRODUCTION=true`.
- RS organizacija mora imati `subdivision_code` `BA-SRP`; FBiH organizacija ne može uključiti OFS.

## 3. Tok jednog računa

1. `markPaid` upiše red u `fiscal_outbox` (jedinstven `idempotency_key` = `{faktura}:{vrsta}:{n}`; `request_id` =
   UUID bez crtica, 32 hex znaka). Za `optional` istovremeno prelaz u `paid`. Job se dispečuje poslije commit-a.
2. Procesor: (a) claim (kratka transakcija, najam `locked_until`), (b) bez transakcije: `GET /api/attention`, pa
   `GET /api/status`. `gsc` `1300` = nema bezbjednosnog elementa, `1500` = traži PIN. **PIN se ne unosi kroz naš
   UI i `POST /api/pin` se nikad ne poziva**; red čeka (backoff najviše 5 min) i prikazuje poruku "unesite PIN na uređaju".
   (c) Ako je ranije bilo slanje čiji je ishod nepoznat: prvo `GET /api/invoices/request/{RequestId}`.
   (d) `POST /api/invoices` sa `RequestId` zaglavljem, `print=false`, `renderReceiptImage=true`,
   `receiptLayout` (Slip/Invoice), `receiptImageFormat`. Prije slanja se u zasebnoj transakciji upiše `posted_at`.
3. Ishodi:
   - HTTP 200 sa `invoiceNumber`: račun je sačuvan u `fiscal_receipts`, red `sent`, na fakturi fiskalne kolone, `required` faktura prelazi u `paid`.
   - Greška sa poljem `invoiceResponse` (OFS: fiskalizovano, pala **štampa**): tretira se kao fiskalizovano, `print_error=true`, **nikad se ne fiskalizuje ponovo**; račun se ponovo prikazuje/štampa iz sačuvane slike.
   - 4xx bez `invoiceResponse`: `failed`, bez automatskog ponavljanja (greška sadržaja, ključa, oznake); ručno "Pokušaj ponovo".
   - 5xx bez `invoiceResponse` ili uređaj nedostupan (veza nije ni uspostavljena): `pending` + backoff (15 s, 1 min, 5 min, 15 min, 1 h), najviše `max_post_attempts` (8) slanja, zatim `failed`.
   - Timeout/prekid veze/200 bez broja računa: **nepoznat ishod**, `needs_reconcile`.
4. Rekonsilijacija (`php artisan fiscal:reconcile`, svakih 5 min u rasporedu): provjera po `RequestId`. Račun postoji → `sent` bez
   ponovnog slanja. Prazno unutar prozora (`reconcile_window_minutes`, 30) → ponovno slanje sa **istim** `RequestId`. Prazno poslije
   prozora ili neuspjela provjera → ne šalje se ništa; red ostaje `needs_reconcile` (razlog `reconcile_window_expired`) za
   ljudsku provjeru jer OFS pamti samo poslednjih 100 zahtjeva. Nakon što čovjek na uređaju potvrdi da računa nema:
   `php artisan fiscal:reconcile --organization=<id> --resend=<outbox_id>`.
5. Backoff i najam se računaju u bazi; `fiscal:process` (svake minute) hvata sve što job nije stigao obraditi.

Mapiranje (sve iz dokumentacije osim označenog):

- Tip: Sale = `Normal`/`Sale`; Refund = `Normal`/`Refund`; Copy = `Copy`/`Sale` (**pretpostavka**: dokumentacija traži obavezan
  `transactionType` i kod kopije, kopija refundacije nije podržana); Training = `Training`/`Sale`.
- `referentDocumentNumber` = broj **fiskalnog** računa izvorne prodaje (npr. `XXXXXXXX-XXXXXXXX-138`), `referentDocumentDT` = `sdcDateTime`
  tog računa; nikad naš interni broj fakture.
- Plaćanja: gotovina `Cash`, kartica (uključujući Monri) `Card`, bankovni prenos `WireTransfer`, osiguranje i novčanik `Other`
  (**pretpostavka**, treba potvrda OFS/PURS).
- Stavke: `name` = naziv usluge iz kataloga (`services.name`, ili ručno prepisan `fiscal_item_codes.fiscal_name`, ili generički
  "Usluga"), **nikad** `price_items.name` (može nositi opis zahvata); `gtin` = `code_number` iz identity kolone dopunjen
  nulama na 8+ cifara (OFS preporuka za artikle bez barkoda), stabilan po stavci cjenovnika; `labels` = oznaka iz `/api/status`.
  Faktura bez stavki (stariji računi) ide kao jedna generička stavka sa ukupnim iznosom.
- Poreska oznaka: zadana oznaka organizacije (bira se samo među onima koje je uređaj vratio) ili prepis po usluzi
  (`fiscal_item_codes.tax_label`, bez UI-a u pilotu). Nepoznata ili nepostojeća oznaka = račun se **ne šalje** (`failed`).
  Nijedan postotak ni slovo nisu u kodu. Grupa stopa: `currentTaxRates` ako je uređaj vraća, inače posljednja grupa iz `allTaxRates`
  sa `validFrom` <= vrijeme uređaja.
- `journal` se ne čita ni ne čuva (OFS zabranjuje štampu tog polja). Štampa i PDF su isključivo slika iz odgovora.
- Na račun idu samo naziv usluge, količina, iznos, oznaka, kod i način plaćanja. Nema vlasnika ili životinje, termina, dijagnoze ni kartona životinje;
  `cashier` je opcioni naziv iz postavki.

## 4. Podaci i bezbjednost

Nove tabele (migracija `0001_01_01_000050`, `db/schema.sql` ažuriran, `SchemaDriftTest` prolazi), sve sa `ENABLE` + `FORCE` RLS i
politikom `tenant_isolation`, i dodate u `deploy:check`: `fiscal_settings`, `fiscal_outbox`, `fiscal_receipts`, `fiscal_item_codes`,
`invoice_lines`.

- API ključ uređaja: `fiscal_settings.api_key_enc` (Laravel `encrypted`, `APP_KEY`), skriven iz serijalizacije, UI prikazuje samo "postavljen",
  ne ide u log, audit, izuzetke, `__debugInfo` profila ni outbox. Poruke grešaka ne nose URL ni tijelo zahtjeva/odgovora.
  (Rotacija `APP_KEY` poništava ključeve, vidi `operations/BREACH-RESPONSE.md`.)
- URL koji unosi vlasnik validira `FiscalUrl`: samo http(s), bez korisničkog imena/lozinke/query-ja, bez 169.254.0.0/16 (metapodaci oblaka).
  **Preostali rizik:** server zove URL koji je unio vlasnik (SSRF prema internoj mreži Hetznera); za produkciju razmotriti allowlist/egress pravila.
- Audit (`access_audit_logs`, bez vlasnika ili životinje, `patient_identity_id` = NULL): `fiscal.settings_updated`, `fiscal.connection_tested`,
  `fiscal.receipt_issued`, `fiscal.attempt_not_completed`.
- Veliki odgovori (slika, QR) su u `fiscal_receipts` (bez enkripcije osim one koju radi disk/baza); ne sadrže podatke o vlasniku ili životinji, ali sadrže
  podatke o obvezniku.

## 5. Konfiguracija u panelu (vlasnik) i platformi

Practice panel, "Fiskalizacija" (samo `owner_admin`): mod, veza (lokalna ili OFS Cloud), adresa, API ključ (maskiran, prazno = ne mijenjaj), serijski broj,
blagajnik, zadana poreska oznaka (padajuća lista iz posljednjeg testa veze), izgled računa (traka/A4), probni rad. "Testiraj vezu" zove samo
`/api/attention` i `/api/status`, ne izdaje račun, ne unosi PIN, i ne radi dok je platformski prekidac isključen. Prikazuje stanje uređaja, poreske
oznake, brojeve u redu (čeka / ishod nepoznat / neuspjelo) i zadnjih 10 zahtjeva. Na fakturi: stanje fiskalizacije, "Pokušaj ponovo", prikaz računa
(slika), kopija i fiskalna refundacija.

Platform panel, "Fiskalizacija": po ambulanti mod, stanje uređaja i brojevi reda (bez ključeva, URL-ova i vlasnika i životinja).

**Transport.** `local`: bazni URL uređaja (OFS API sluša na portu 3566), `Authorization: Bearer`. `cloud`: isto uz `X-Teron-SerialNumber`;
**bazni URL OFS Clouda nije u dokumentaciji pa je obavezan unos, bez zadane vrijednosti** (`config('…ba-srp.cloud_base_url')` je samo rezerva). Aplikacija radi
u oblaku (Hetzner) a uređaj je u ambulanti: `local` URL radi samo ako ga server stvarno doseže (VPN/tunel ili lokalni agent). Lokalni agent
(izlazna veza ambulante prema nama) **nije implementiran**; port 3566 ne treba izlagati internetu (dokumentacija upozorava na
`authorizeRemoteClients=false`).

## 6. Šta nije provjereno

- Ništa nije probano na pravom uređaju ni na sandboxu PURS. Svi testovi su protiv lažnog uređaja koji je naš prepis dokumentacije.
- Šema tijela greške (4xx/5xx) nije u dokumentaciji; pretpostavka je da `invoiceResponse` postoji samo kad je fiskalizacija obavljena.
- Format odgovora `GET /api/invoices/request/{id}` i da je prazno tijelo (200/204) jedini znak "nema računa" (dokumentacija: "prazan odgovor").
- Da li se isti `RequestId` smije ponoviti nakon prazne provjere (pitanje OFS-u 6); koristimo isti.
- Ponašanje `dateAndTimeOfIssue` za `Normal` (ne šaljemo ga), A4 izgled, `email` polje (ne koristimo), više uređaja po obvezniku.
- Avansi: depoziti i paketi termina (Moj Veterinar ih ima; `Advance`, `/api/invoices/final` nisu implementirani, vidi odjeljak 10), rate.
- Da li neutralan naziv usluge i interni GTIN prihvata PURS inspekcija (pitanje 8/5).

## 7. Šta tražiti od vlasnika, OFS-a i Poreske uprave

**OFS (esir@ofs.ba, 080 050 088):**
1. Uslovi za integraciju softvera trećih lica: ugovor, naknada, certifikacija, SLA; ko je strana (obveznik, mi, oboje).
2. Test uređaj ili sandbox (testni BE/PIN, test SUF); ključ i serijski broj za OFS Cloud.
3. OFS Cloud: bazni URL, autentifikacija, dostupnost kad je uređaj offline, TLS, limiti, lokacija obrade, ugovor o obradi podataka.
4. Preporučen način pristupa iz oblaka (agent ili cloud); HTTPS na LAN-u; stabilnost IP adrese; `authorizeRemoteClients`.
5. Šema grešaka i kodovi (razlika prije/poslije fiskalizacije, semantika `invoiceResponse`).
6. `RequestId`: rok čuvanja (dokumentacija: 100), smije li se isti ponoviti nakon prazne provjere, jedinstvenost po uređaju.
7. Konkurentnost, tipično vrijeme odgovora, maksimalan broj stavki.
8. GTIN: potvrda da se interni ID dopunjen nulama prihvata za sve usluge; ograničenja naziva stavke.
9. Poreske oznake: spisak i važenje po `taxGroupRevision`, najava izmjena (GTIN je ranije uveden kratkim rokom).
10. Plaćanje osiguranjem/novčanikom: koji `paymentType`; vaučeri i paketi.
11. Isti `transactionType` za `Copy`; `dateAndTimeOfIssue` za `Normal`; `email` polje (ko šalje).
12. A4 izgled (prijava), eksterni USB štampač; PIN/BE: isticanje, preporuka za 24/7 rad.
13. Ko je kontrolor/obrađivač za OFS Cloud i portal; verzije i kompatibilnost unazad; potvrda cjenovnika (uređaj 530 KM + 29 KM mjesečno, prema ofs.ba/troskovnik, provjeriti).

**Poreska uprava RS (PURS) / poreski savjetnik:**
1. Da li softver koji samo poziva API odobrenog ESIR-a mora i sam biti odobren/upisan kao dobavljač (Zakon čl. 7, 13; kazna čl. 25).
2. Obaveza po djelatnosti (veterinarske usluge: obaveza i poreska oznaka nisu potvrđene) i prelazni rokovi.
3. Neutralan naziv stavke ("Usluga") i interni GTIN za usluge.
4. Poreska oznaka za usluge (oslobođenje od PDV nije isto što i izuzeće od fiskalizacije).
5. Trenutak prometa za depozit/rate/pakete (nije implementirano); dozvoljenost naknadne fiskalizacije kad uređaj nije dostupan (5 dana).
6. Naša pretplata ambulantama: traži li fiskalni račun (pitanje za poreskog savjetnika).

## 8. Puštanje u rad, korak po korak

0. Preduslovi (vlasnik): pisani odgovor PURS na pitanje 1; dogovor sa OFS-om; test uređaj + testni BE/PIN ili cloud sandbox ključ.
1. **Razvoj/QA (staging, `FISCALIZATION_BA_SRP_ENABLED=true`, ne produkcija):** organizacija sa `subdivision_code=BA-SRP`, uređaj priključen na
   sandbox SUF poreske uprave. Panel > Fiskalizacija: unijeti adresu, ključ, serijski broj; "Testiraj vezu"; izabrati poresku oznaku (potvrditi sa računovođom).
2. Probni rad (`Training`): nekoliko naplata; provjeriti zahtjev, izgled računa, brojeve u redu. Training računi se ne provjeravaju kao fiskalni.
3. Sandbox poreske uprave: pravi tip računa u mod `optional`; prodaja, kopija, refundacija; provjera računa na sandbox verifikaciji (pitanje OFS 20); isključiti mrežu usred
   poziva (nepoznat ishod) i provjeriti `fiscal:reconcile`; ukloniti papir/odspojiti štampač; izvaditi karticu (BE) i provjeriti poruke.
4. Zapisati rezultate i ispraviti pretpostavke iz odjeljka 6 u kodu i testovima prije nastavka.
5. **Produkcija po ambulanti:** ambulanta kupuje uređaj i BE preko OFS-a; prijava poslovnog prostora i mjesta prometa kod PURS; platformski prekidac
   `FISCALIZATION_BA_SRP_ENABLED=true`; vlasnik ambulante unosi adresu, ključ, serijski broj; test veze; mod `optional` prvih dana (naplata ne stoji),
   zatim `required`. Pratiti platformski pregled i `fiscal:reconcile` izlaz.
6. Ažurirati pravne dokumente (uslovi, DPA, podobrađivači: OFS Cloud/portal ako se koristi) prije prvog stvarnog računa.

## 9. Poznata ograničenja

- Nema lokalnog agenta; `local` transport traži da server doseže uređaj.
- Nema avansa/depozita/konačnog računa, nema djelimične refundacije (samo puna), nema kopije refundacije.
- Nema UI-a za prepis naziva/oznake po usluzi (kolone postoje).
- Nema alarma za rok od 5 dana (zakon, čl. 11); `pending` redovi stariji od toga se vide u panelu i platformskom pregledu.
- U rezimu `off` postojeći tok ostaje: faktura ostaje `issued` ako sinkrona fiskalizacija nije konfigurisana (postojeće ponašanje, uz obavijest o vlastitom uređaju).

## 10. Moj Veterinar: razlike u odnosu na pilot

- **Jurisdikcija iz organizacije** (ne globalno): zasebno polje `organizations.fiscalization_jurisdiction` (ključevi koji su već u bazi: `fbi` = Federacija BiH, `rs` = Republika Srpska, `serbia`, `mk`); ručni izbor ima prednost. Ako nije izabrana,
  za BiH se entitet izvodi iz izabranog grada (`geo_cities.area_code`: `srp` -> Republika Srpska, `fbih` -> Federacija; Brčko i sve ostalo je nepodržano), inače je jurisdikcija neodrediva i fiskalizacija pada (fail-closed).
  Migracija `0150` uklanja raniju zadanu vrijednost `fbi` (ranije je svaka nova ambulanta tiho dobijala Federaciju); postojeći redovi zadržavaju vrijednost jer se zadano ne može razlikovati od izbora.
- **Uklonjeno:** `FbiAdapter` (izmišljen protokol i endpoint), reference na nepostojeće adaptere i podrazumijevane endpointe u `config/fiscalization.php`. `FiscalizationService` je sada tanak ulaz: samo `rs` (OFS, outbox) može biti ukljucen, sve ostalo baca
  izuzetak prije ikakvog upisa ili mrežnog poziva. Stari tok je u `FiscalizationLog` upisivao cio zahtjev sa **imenom vlasnika, adresom i poreskim brojem** i `getMessage()` izuzetka; to više ne postoji (tabela `fiscalization_log` ostaje samo kao istorija).
  `fiscalization:retry-failed` je zadržan kao no-op alias (retry radi outbox: `fiscal:process`, `fiscal:reconcile`).
- **Račun je jedna neutralna stavka** ("Usluga") na UKUPAN iznos; `line_items` (nazivi usluga, lijekovi, životinja) se ne čitaju. Nema podataka o vlasniku (`buyer_*` se više ne šalju) ni životinji.
- **Naplata se vezuje na `InvoiceFiscalObserver`** (jedno mjesto za SVE tokove koji račun prevode u `paid`: `Invoice::recordPayment`, `Payment::complete`, depozit, paket, ručna izmjena). Mod `required`: status se zadržava dok uređaj ne vrati fiskalni račun
  (primljeni iznos ostaje u `paid_amount`); mod `optional`/probni: `paid` odmah, zahtjev ide u outbox.
- **Avansi [PROVJERA]:** račun na koji je primijenjen depozit (`appointment_deposits.applied_invoice_id`, plaćanje `DEP-*`) i račun prodaje paketa (`owner_packages.invoice_id`, `PKG-*`) ostaju van OFS toka (`FiscalAdvanceGuard`; čl. 4 i 6 Zakona).
  Ne uključivati mod `required` za ambulante koje koriste depozite ili pakete.
- **Vrijeme:** aplikaciona zona je `Europe/Sarajevo`, a sesija baze UTC; vremena outbox-a se zato pišu i porede u UTC (`CarbonImmutable::now('UTC')`) da `next_attempt_at`/`locked_until` ne bi kasnili sat vremena.
- **RLS:** `FORCE ROW LEVEL SECURITY`, politika po `app.current_organization_id`; pozadinski rad ide kroz `TenantContext::runAs` (`RunsInOrganization`). `db/schema.sql` je regenerisan (`pg_dump` 17 po `scripts/dump-schema.sh`).
- Platform (admin) pregled stanja fiskalizacije nije prenesen; stanje po ambulanti je na stranici "Fiskalizacija" (samo ambulanta u Republici Srpskoj, uloga `org_admin`).
- Tabela `fiscal_item_codes.price_item_id` nema FK (vet nema cjenovnik stavki); koristi se samo generički kod.
