# Ugovori integracija i kompatibilnost

Ovaj dokument precizira zahtjeve za vanjske i klijentske ugovore. Postojeći OpenAPI iz 001 definiše javni direktorijum, slotove, hitnu dostupnost, certifikate i informativnu trijažu. Laravel rute su trenutno djelimično neusaglašene s tim ugovorom. Prije implementacije nove API verzije prvo odlučiti kanonski oblik rute, zatim istovremeno ažurirati OpenAPI, Laravel rute, PWA i Flutter klijente. Ne uvoditi alias bez testa kompatibilnosti i datuma uklanjanja.

## Zajednička pravila

- API koristi JSON i UTF-8. Datumi/vremena u API porukama su ISO 8601 sa offsetom. Persistirani termini normalizuju se u UTC, a odgovor uključuje vremensku zonu lokacije.
- Svaki odgovor greške sadrži stabilan `code`, lokalizabilan `message`, opcioni `field_errors` i `request_id`. Klijenti ne smiju zavisiti od teksta poruke.
- Svaka promjena poslovnog stanja nosi idempotency ključ kada se može ponoviti nakon timeouta. Ključ je ograničen na autentifikovanog aktera ili javni booking kontekst, operaciju i tenant. Server čuva hash normalizovanog zahtjeva i ishod najmanje tokom dokumentovanog roka ponavljanja.
- Ponovljen ključ s istim tijelom vraća originalni rezultat bez ponavljanja sporednih efekata. Isti ključ s drugim tijelom vraća `409 idempotency_key_reused`. Klijenti generišu novi ključ samo za novu namjeravanu radnju.
- Outbox zapis nastaje u istoj DB transakciji kao promjena izvora. Worker poslije commita dostavlja barem jednom. Potrošač deduplikuje prema `event_id` i primaocu. Poslovni događaj sadrži `event_id`, `event_type`, `schema_version`, `occurred_at`, `organization_id` gdje je primjenjivo, referencu agregata, korelaciju i minimalni payload.
- Queue posao pri izvršenju ponovo provjerava trenutni tenant, status entiteta, grant i svrhu. Ranije kreirana poruka ili potpisani URL ne produžavaju opozvani pristup.
- Audit zaštićenih čitanja, izmjena, potpisa, izvoza, opoziva i slanja regulatornih podataka je append-only. Audit čuva aktera, tenant/instituciju, radnju, vrijeme, svrhu, cilj i ishod. Ne čuva sadržaj anamneze, tokene, signed URL, tačne koordinate vlasnika/životinje ni tajne dobavljača.
- HTTP 429 uključuje `Retry-After` kad je poznat. Privremeni kvar vraća 503 uz `request_id`. Ne koristiti 2xx za neuspješnu poslovnu radnju.
- Ugovori verzionišu se odvojeno od aplikacije. Promjena obaveznog polja, značenja statusa ili autorizacije traži novu verziju. Dodavanje opcionalnog polja može biti kompatibilno ako klijenti ignorišu nepoznata polja.

## Autentifikacija i autorizacija

| Klijent | Dokaz identiteta | Provjera pri svakom zahtjevu |
|---|---|---|
| Gost / direktorijum | Nema korisničkog tokena | Rate limit, javni status/listing, allowlist polja; IP nije zamjena za autorizaciju |
| Vlasnička PWA/Flutter | OTP izazov razmijenjen za Sanctum sesiju/token | Vlasnik/staratelj, aktivno pravo nad životinjom, vidljivost projekcije i svrha |
| Osoblje ordinacije | Sanctum/odobrena sesija | Aktivno članstvo, tenant iz sesije, uloga/dozvola, aktivna licenca za kliničke radnje |
| Terenski uređaj | Autentifikovan korisnik plus registrovani uređaj s rotirajućim, opozivim credentialom | Članstvo, organizacija, uređaj, dodijeljeni objekti, verzija paketa i rok sinhronizacije |
| Komora/ministarstvo | Odvojena institucionalna autentifikacija, MFA; servisni identitet za sistemski promet | Institucija, jurisdikcija, mandat, svrha, polja i obuhvat predmeta |
| Vanjski webhook | Potpis/HMAC ili mTLS prema mogućnostima dobavljača | Potpis nad sirovim tijelom, timestamp i zaštita od replaya, allowlist događaja |

Tenant i institucionalni kontekst nikad se ne prihvataju iz nepouzdanog body/query parametra kao dokaz prava. Platform administrator nema implicitno pravo čitanja kliničkih zapisa.

## Kanonski ugovori klijentskih API-ja

### OTP i portal

1. `POST /api/v1/portal/auth/otp/send` prima normalizovan email ili telefon i kanal koji je dozvoljen za nalog. Odgovor je isti bez obzira postoji li nalog. Rate limit se primjenjuje po kombinaciji uređaja i kanala uz dodatnu zaštitu od zloupotrebe.
2. `POST /api/v1/portal/auth/otp/verify` prima izazov i kod. Izazov je kratkotrajan, jednokratan, vezan za kontakt, ograničen broj pokušaja i ne može se ponovo upotrijebiti. Uspjeh izdaje credential za portal, ne cross-clinic grant.
3. `POST /api/v1/portal/auth/logout` opoziva trenutni credential. Promjena kontakt podataka zahtijeva novu verifikaciju.
4. `GET /api/v1/portal/animals`, zapisi i preventive vraćaju samo autorizovanu projekciju. ID životinje sam po sebi ne daje pravo. Neautorizovan zapis vraća stabilan 404/403 prema odabranoj anti-enumeration politici.
5. `POST /api/v1/portal/consents` kreira grant za eksplicitnog primaoca, izvor, životinju, kategorije, svrhu, početak i istek. Opoziv je idempotentan i djeluje prije narednog čitanja.
6. Lista i pojedinačni odgovori paginiraju i ograničavaju maksimalni raspon. Portal nikad ne izlaže interni storage path.

### Javni direktorijum, hitno i booking

- Direktorijum vraća objavljena polja i kešira samo javnu projekciju. Hitna pretraga nikad ne vraća prazan rezultat i prikazuje pozivni broj prije svakog koraka prijave/zakazivanja. Koordinate iz upita su prolazne i nikada se ne bilježe u aplikacijske logove/traces.
- Slotovi su agregirana dostupnost, bez pojedinačnih rezervacija i identiteta klijenata. Rezervisani hitni slotovi nisu dostupni običnom bookingu.
- Za javni booking klijent bira lokaciju/uslugu, dobija slot i šalje idempotency ključ. Identitet ordinacije dolazi iz validiranog javnog sluga/lokacije. Organizacija se nikad ne bira proizvoljno u payloadu.
- Odgovor razlikuje `confirmed` i `requested`. Indirect booking vraća zahtjev na čekanju i ne obećava termin. Potvrda se vraća tek kad su svi obavezni resursi atomarno rezervisani.
- Poznata zauzetost vraća 409 `slot_unavailable`. Nevažeći ili zatvoren slot vraća 422 `slot_not_bookable`. Rate limit vraća 429. Tijelo ne otkriva druge klijente ni zauzete resurse.
- Otkazivanje/izmjena online termina zahtijeva portal credential i provjeru prava nad terminom. Pravila roka otkazivanja su verzionisana konfiguracija ordinacije.

### Cross-clinic grant i QR

- Grant identifikuje primaoca (organizacija i po potrebi konkretnog korisnika), izvor, životinju, kategorije, svrhu i rok. Čitanje zahtijeva podudaranje svih tih atributa i ponovnu provjeru statusa na svakom zahtjevu.
- OTP izazov dokazuje kontrolu kontakta vlasnika. On sam ne daje dozvolu za kliničko čitanje dok se grant ne kreira i ne evidentira.
- Certifikacijski QR verifikuje jedan objavljeni certifikat s minimalnim odgovorom i opozivom. QR za dijeljenje je zaseban, kratkotrajan, namjenski token koji se ne koristi kao certifikacijski token. Token je neprozirni nasumični credential, čuva se kao hash, ne sadrži ID životinje i nikad se ne loguje.
- Nakon isteka ili opoziva API vraća isti odgovor za nevažeći token kako bi se smanjila mogućnost enumeracije.

### Terenski sync

Kanonski endpoint je `POST /api/v1/field/sync`. Zahtjev sadrži `contract_version`, `device_id`, `batch_id` i ograničen niz operacija. Operacija ima UUID klijenta, tip, `base_version`, `occurred_at` i normalizovani payload. Limit veličine paketa, broja operacija i starosti offline paketa je konfigurisan.

Odgovor daje ishod za svaki UUID:
- `accepted` — promjena je trajno prihvaćena.
- `duplicate` — UUID i hash odgovaraju već obrađenom zahtjevu, vraća se prethodni ishod.
- `conflict` — stanje ili `base_version` se promijenio, zahtijeva korisničku odluku.
- `rejected` — autentifikacija, licenca, tenant, uređaj ili poslovno pravilo odbija unos.
- `retryable` — privremeni kvar, sigurno ponoviti isti UUID i sadržaj.

Isti UUID s drugim hashom vraća konflikt i ne mijenja postojeći zapis. Serverski timestamp je vrijeme prijema, a klijentsko vrijeme je nepotvrđena metapodatkovna vrijednost. Offline zapis je nacrt dok ga ovlaštena osoba ne pregleda i potpiše. Potrošnja lagera ponovo provjerava lot i količinu u server transakciji. Opozvan uređaj ne može preuzeti novi paket niti poslati promjene. Odgovor ne potvrđuje klinički potpis koji nije eksplicitno izvršen.

## Outbox, retry i observability

Preporučena stanja dostave su `pending`, `delivering`, `delivered`, `retry_wait`, `needs_review` i `dead_letter`. Svaki pokušaj čuva vrijeme, klasifikaciju odgovora, broj pokušaja i siguran tehnički razlog. Ograničeni exponential backoff s jitterom koristi se za mrežne greške i 5xx. 4xx validacijsko odbijanje ne ponavlja se automatski. Rate limit od primaoca poštuje `Retry-After`.

Timeout poslije slanja označava ishod kao neizvjestan. Prije novog slanja sistem provjerava idempotency/status primaoca. Ako primalac nema status lookup ni idempotency, događaj ide u ručnu provjeru umjesto slijepog ponavljanja. Dead-letter stavka se može ponovo pustiti samo ovlaštenom operateru uz audit razloga.

Metričke oznake su ograničene na servis, ugovor, verziju, tip događaja, rezultat i jurisdikciju. Ne koriste se owner/animal ID, mikročip, telefon, simptomi ni koordinate kao metric label. Korelacijski ID nije autorizacijski token.

## Regulatorni i fiskalni adapteri

Svaki adapter ima vlasnika procesa, jurisdikciju, verziju ugovora i šifarnika, izvor pravnog/operativnog zahtjeva, sandbox dokaz, timeout, limit, autentifikaciju, polja dozvoljenog payload-a, idempotency pravilo i kontakt za incidente.

Regulatorni predmet prolazi kroz `prepared`, `submitted`, `acknowledged`, `rejected`, `uncertain`, `needs_review` ili `corrected`. Tehnički prijem nije potvrda nadležnog organa. Za odbijanje se čuva kod i siguran opis, a korekcija pravi novu verziju koja referencira prethodnu prijavu. Obavezna prijava ne šalje se dok odobrena jurisdikcijska pravila ne odrede osnov, polja, rok i primaoca. AMR/mape se agregiraju po dozvoljenoj prostornoj jedinici i kontrolišu male grupe.

Fiskalni adapter prima nepromjenjiv snapshot računa, jurisdikciju, valutu, poreznu osnovicu i stabilni poslovni ključ. Storniranje je nova kompenzaciona transakcija s referencom na račun. Potvrđeni odgovor provjerava potpis, identifikator računa i iznose. Ponovljen webhook/event ne stvara drugi fiskalni račun. Timeout nakon slanja je `uncertain` dok status provjera ili ručna provjera ne utvrdi ishod.

## Trenutne razlike između OpenAPI i Laravel ruta

Provjera je napravljena prema `.specify/specs/001-core-platform/contracts/openapi.yaml`, `platform/routes/api.php` i `platform/routes/web.php`.

| Oblast | OpenAPI 001 | Laravel trenutno | Potrebno usklađivanje |
|---|---|---|---|
| Slotovi | `GET /public/slots?location_id&service_id` | `GET /api/public/{slug}/booking/slots` | Odabrati jednu kanonsku rutu i oblik identifikatora. Ako se zadrži slug ruta, ažurirati OpenAPI i klijente. |
| Booking zahtjev | `POST /public/{slug}/booking-requests` i status workflow | `POST /api/public/{slug}/booking/appointments` | Uskladiti resurs i status `requested/confirmed`, idempotency i odgovor bez curenja zauzetosti. |
| Hitna pretraga | `GET /public/emergency/nearby` | Isto postoji kao `/api/public/emergency/nearby`, ali je nakon parametarske `/emergency/{id}` rute | Pomjeriti statičnu rutu prije `/{id}` i dodati router test. |
| Kreiranje hitnog predmeta | Nije definisano kao u ovom OpenAPI izvodu | `POST /api/public/emergency`, status `GET /api/public/emergency/{id}` | Dodati odvojeni ugovor, anti-enumeration status credential i retention pravila ili ukloniti rutu ako nije potrebna. |
| OTP prijava | OpenAPI pokriva samo javne API površine | `/api/portal/auth/otp/send` i `verify` su unutar `auth:sanctum` grupe | OTP send/verify moraju biti dostupni prije tokena, uz rate limit i generički odgovor. Premjestiti samo te rute iz zaštićene grupe. |
| Portal token | Nije opisano u javnom OpenAPI-ju | `/api/portal/*` koristi `auth:sanctum` | Definisati poseban zaštićeni OpenAPI dokument ili uključiti portal sheme s odgovarajućim security zahtjevima. |
| Field sync | Nije u OpenAPI-ju niti ruti | Nema rute | Dodati verzionisani endpoint, uređaj auth, schema i per-operation response prije Flutter/PWA implementacije. |
| V1 prefix | OpenAPI serveri uključuju `/v1` | Laravel automatski prefiksuje `/api`, ali ruta fajl nema eksplicitni `v1` | Potvrditi verzionisanje u bootstrap/routeru. Trenutno specifikacija i runtime URL nisu očito usklađeni. |
| Webhookovi | Nisu u javnom OpenAPI-ju | Payment i messaging hookovi postoje pod `/api/webhooks` | Zaseban interni webhook ugovor; provjeriti potpise, replay zaštitu i idempotentnost. |

OpenAPI javni certifikat opisuje povrat podataka o životinji, vlasniku, vakcinama i veterinaru. To treba suziti na minimum nužan za provjeru certifikata i uskladiti s pravilom privatnosti. OpenAPI navodi UUID za token i jednokratnost. Implementacija treba koristiti neprozirni token visoke entropije, hash u bazi, istek i opoziv, uz jednokratnost samo ako je potvrđena namjena QR-a.

## Acceptance za svaki integracijski ugovor

- OpenAPI validacija prolazi i rute odgovaraju metodi, putanji, auth middleware-u i obliku odgovora.
- Feature testovi pokrivaju anoniman, pogrešan tenant, opozvan grant/uređaj, nedostajuću svrhu, replay, retry, idempotency isti/drugačiji payload i timeout nakon udaljenog uspjeha.
- Dva paralelna ista zahtjeva proizvode jedan poslovni rezultat i isti odgovor.
- U testu se dokazuje da aplikacijska DB uloga ne može zaobići tenant RLS.
- Log capture test potvrđuje da nema tokena, signed URL-a, anamneze, vlasničkih koordinata ni osjetljivih payload-a.
- Sandbox test koristi sintetičke podatke, bilježi contract version i potvrdu primaoca, te nikad ne koristi stvarne kliničke podatke.
