# Spec 007: Vlasnički web portal i PWA (`/moj-portal`)

Status: implementirano u grani `feat/owner-web-portal-pwa` (čeka pregled). Sav izlaz i pravila su preporuka za ljudski pregled, ne definitivan zaključak. Nadograđuje ADR-0016 i spec 005/006; odluke su u ADR-0018.

## Korisnici
1. **Građanin sa kućnim ljubimcima**: ID kartice ljubimaca, vakcinacije i dehelmintizacije (sa rokovima), lijekovi, težina, nalazi (potpisani), dokumenti, termini, podsjetnici, QR profil za izgubljenog ljubimca, prijava izgubljenog ljubimca.
2. **Poljoprivrednik / stočar**: gazdinstva, stada, grla (ušne markice), zdravstveni i reproduktivni događaji stada, **karence** (istaknuto, „pomoć, ne pravni savjet“), uzorci i laboratorijski nalazi (status, rezultat sa referentnim vrijednostima, PDF), podsjetnici.
3. **Oba tipa u istom nalogu**: navigacija pokazuje samo ono što vlasnik ima; više ambulanti za isti telefon se bira nakon prijave.

## Scenariji
- S1 Vlasnik otvori `/moj-portal`, unese telefon, dobije SMS kod, unese ga i vidi svoju početnu. Nepoznat telefon dobija isti odgovor i nikakav SMS.
- S2 Telefon je upisan u dvije ambulante: nakon koda bira ambulantu; izbor tuđeg reda se odbija; promjena ambulante je moguća iz menija „Više“.
- S3 Pet owner vidi ID karticu (silueta po vrsti), vakcinacije sa oznakom „kasni“, nalaze i QR profil; poljoprivrednik vidi aktivne karence u istaknutom upozorenju sa brojem preostalih dana.
- S4 Vlasnik pregleda uzorak: neoslobođen uzorak ne postoji za njega (404); gotov uzorak prikazuje rezultate sa referentnim opsegom i oznakom, napomenu veterinara i PDF.
- S5 Vlasnik zakaže termin: izbor ljubimca i usluge, datum, slobodna vremena kao dugmad; rezervaciju radi `OwnerBookingService`. Otkazivanje je dozvoljeno do `PORTAL_CANCEL_MIN_HOURS` prije početka; kalendar (ICS).
- S6 Vlasnik preuzme dokument, izvezi svoje podatke (JSON), povuče marketing saglasnost ili saglasnost za dijeljenje, ode na stranicu za zahtjev brisanja naloga (postojeći tok `vlasnik/zahtjev`).
- S7 Vlasnik A nikad ne vidi podatke vlasnika B (isti ni drugi tenant), niti u listama niti preko ID-a u URL-u.
- S8 Aplikacija se može instalirati (Android/desktop prompt, iOS uputa); bez mreže se prikazuje stranica „nema veze“ bez ikakvih ličnih podataka.

## Pravila autorizacije
- Sesija dokazuje red `owners` SMS kodom; `EnsureWebPortalOwner` pri svakom zahtjevu provjerava aktivnost, idle/apsolutni istek i postavlja owner-scoped RLS kontekst (kao `portal.owner` za API). Vlasnik ne šalje i ne bira ni owner ni organization id.
- Svi podaci dolaze iz API kontrolera (`PortalApiBridge`) pod RLS; kontroleri ostaju drugi sloj. Zapis vlasnik piše samo preko postojećih kontrolera (zakazivanje, otkazivanje, saglasnosti, omiljeno, izgubljeni ljubimac, QR profil, čitanje obavještenja).
- Karenca, rezultati i nalazi su informativni; potpisani nalaz piše i potpisuje veterinar (Ustav §1).

## Model podataka
Bez nove tabele i migracije (portal čita postojeće tabele pod politikama 0031/0033; spisak redova i aktivna ambulanta žive samo u serverskoj sesiji: `portal.owner_ids`, `portal.owner_id`, `portal.started_at`, `portal.last_seen_at`, `portal.login_phone`). Aditivna polja u API odgovorima: `species_code` (životinja), `animal_id` (vakcinacija, lijek, dehelmintizacija). Konfiguracija: `portal.web.idle_minutes` (`PORTAL_WEB_IDLE_MINUTES`, 120) i `portal.web.absolute_minutes` (`PORTAL_WEB_ABSOLUTE_MINUTES`, 10080).

## Rute
`/moj-portal`: `prijava`, `prijava/kod`, `ambulanta`, `odjava`, `jezik/{lang}`, `vise`, `ljubimci[/{id}]`, `ljubimci/{id}/qr`, `nalazi/{id}`, `zdravlje`, `gazdinstva[/{id}]`, `karence`, `uzorci[/{id}]`, `termini`, `termini/novi`, `termini/{id}/otkazi|kalendar`, `dokumenti[/{id}/preuzmi]`, `podsjetnici`, `obavjestenja[/{id}/procitano]`, `saglasnosti[/{id}/povuci|marketing/{purpose}]`, `omiljeno`, `izgubljeni`, `podaci[/izvoz]`; PWA: `manifest.webmanifest`, `sw.js`, `offline`. Nije API: nema promjene u `openapi.yaml`.

## Audit događaji
Novo: `portal.web_login` (ambulanta izabrana/prijava), `portal.web_logout`, `portal.web_otp_failed` (HMAC telefona, bez broja). Postojeći iz kontrolera ostaju i važe za web: `portal.records_read`, `portal.record_read`, `portal.lab_results_read`, `portal.sample_read`, `portal.herd_health_read`, `portal.withdrawals_read`, `portal.document_downloaded`, `portal.export`, `portal.appointment_booked|cancelled`, `portal.favorite_*`, `portal.lost_pet_*`, `portal.pet_profile_*`. Audit ne sadrži tekst nalaza, telefon ni kod.

## Dizajn
Redizajn brenda: šumsko zelena i pješčana, zaobljeni oblici, Nunito/Figtree (lokalno), ID kartica ljubimca i siluete, tamni mod (sistemski + ručni izbor, `data-theme`), 360px bez horizontalnog skrola (kartice umjesto tabela, donja navigacija na telefonu, gornja ≥52rem), `viewport-fit=cover` i safe-area, fokus-prsten, „preskoči na sadržaj“, boje statusa provjerene za WCAG AA (test), `prefers-reduced-motion`. Srpski latinica je zadani jezik; bs, hr, en, sr-Cyrl dostupni preko `jezik/{lang}`; riječ „termin“ svugdje.

## Sigurnost
CSRF i sesija (`web` grupa), CSP bez inline skripti i stilova, `no-store`, `noindex`, regeneracija sesije pri prijavi, idle i apsolutni istek, brzinska ograničenja sa vlastitim prefiksima, isti limiti slanja SMS-a kao API (dijeljeni brojači), bez enumeracije naloga.

## Acceptance (testovi)
`tests/Feature/PortalWeb/OwnerWebPortalTest.php` (prijava, enumeracija, limiti, izbor ambulante, istek, izolacija A/B u istoj i drugoj ambulanti, uzorci/dokumenti/termini/obavještenja, karence, izvoz, saglasnosti, zaglavlja, CSP, CSRF, jezik, svi ekrani), `OwnerWebBookingTest.php` (zakazivanje kroz `OwnerBookingService`, tuđi ljubimac/usluga/prošlo vrijeme), `OwnerWebPwaTest.php` (manifest, ikone, service worker bez keširanja ličnih podataka, offline stranica, meta tagovi, WCAG AA, prevodi: ista struktura ključeva u 5 jezika i svi korišteni ključevi postoje).

## Plan migracije
Nema šeme ni podataka za migrirati. Uključivanje: `routes/web.php` učitava `routes/portal-web.php`; potrebni su SMS provajder, `SESSION_DRIVER=redis` i `SESSION_SECURE_COOKIE=true` u produkciji.

## Otvoreno / NEPOTVRĐENO
- Lighthouse rezultat nije dio CI-ja (vidi `tasks.md`); ručna provjera u headless Chrome je opisana u tasks.md.
- Pravna ocjena prikaza karence i nalaza; potvrda prevoda (bs/hr/sr-Cyrl) od izvornog govornika.
- Kreiranje dijeljenja kartona iz weba; web push; offline pregled (namjerno isključen zbog zdravstvenih podataka).
- Mobilna prijava sa izborom ambulante (`PORTAL_OTP_REQUIRE_PRACTICE`) je posao Flutter tima.

### Registracija lozinke na webu
- Vlasnik preko prijave kodom otvara registraciju za odabranu ambulantu. Unosi evidentirani e-mail kao korisničko ime i potvrđuje lozinku. Kod ostaje način oporavka.
- Samo svježa sesija potvrđena kodom smije postaviti lozinku. Prijava provjerava svaki aktivni zapis zasebno. Ista adresa ne daje pravo na tuđe podatke.
- Migracija dodaje opcionalni skriveni portal_password_hash na owners. Hash se veže za kontakt i ID zapisa. Anonimizacija ga briše. Povrat migracije uklanja kolonu.
- Audit portal.web_password_set, portal.web_password_failed i postojeći portal.web_login bez tajni.
- HTTP test pod RLS provjerava registraciju, pogrešnu lozinku i izolaciju ambulanti sa istim e-mailom.
- Za jedinstvenu adresu registracija direktno traži kod kroz DeliverPortalOtp. Ako je adresa zajednička, korisnik se prijavljuje preko telefona, bira ambulantu i otvara Više. Kanal određuje postojeća konfiguracija iz specifikacije 008. Kod potvrđuje pristup izabranom kanalu, a e-mail služi kao korisničko ime.
