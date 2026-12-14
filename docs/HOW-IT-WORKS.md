# Stranica "Kako radi" (/kako-radi)

Javna stranica sa koracima za dvije publike (ordinacija, vlasnik/farmer), videom, pozivom na akciju i FAQ. Referentna implementacija; ista struktura se prenosi u ostale proizvode (`scripts/port-how-it-works.md`).

## Šta gdje živi

| Dio | Putanja (u `platform/`) |
|---|---|
| Ruta `how-it-works` | `routes/web.php`, `app/Http/Controllers/Public/HowItWorksController.php` |
| Pogled | `resources/views/public/how-it-works.blade.php` |
| Tekstovi (sr, bs, hr, en, sr-Cyrl) | `lang/<locale>/how_it_works.php`, link u meniju: `app.nav_how` |
| Konfiguracija | `config/how_it_works.php` (video, screenshotovi) |
| Zaglavlje i podnožje | `resources/views/components/site/{header,footer}.blade.php` |
| Video komponenta | `app/View/Components/VideoEmbed.php`, `resources/views/components/video-embed.blade.php`, `public/brand/video-embed.{js,css}` |
| CSP | `app/Http/Middleware/VideoEmbedCsp.php` (registrovan u `bootstrap/app.php`) |
| Stil stranice | `public/brand/how-it-works.css` |
| Sitemap | `DirectoryPageController::sitemap()` (`/imenik/sitemap.xml`) |
| Testovi | `tests/Feature/HowItWorksPageTest.php` |

Sadržaj opisuje samo ono što kod radi. Kad se funkcija promijeni, ažurirajte korak u svih pet jezičnih fajlova (test provjerava da imaju iste ključeve). Koristi se riječ "termin".

## Zamjena ili dodavanje screenshota

1. Snimite ekran iz demo okruženja (seed `ClinicMvpDemoSeeder`, izmišljeni podaci, svijetla tema, širina 1280). Nikad stvarni lični podaci.
2. Sačuvajte PNG u `docs/marketing/screenshots/` po konvenciji `<oblast>-<naziv>-1280-light.png`.
3. U `scripts/how-it-works-optimize.mjs` upišite fajl u `SOURCES` (ključ je ime izlaza), pa iz korijena repoa: `npm i --no-save sharp && node scripts/how-it-works-optimize.mjs`. Nastaju `platform/public/brand/how-it-works/<ime>-1280.webp` i `-640.webp`.
4. U `config/how_it_works.php` (`images`) upišite ime i stvarne dimenzije 1280 fajla (ispisuju se u koraku 3; koriste se kao `width`/`height` radi sprečavanja pomjeranja izgleda). Redoslijed slika prati redoslijed koraka u lang fajlu.
5. Za novi ili izmijenjen korak ažurirajte `steps` (naslov, tekst, `alt`) u svih pet lang fajlova. Test `screenshotFilesExistWithDeclaredSizes` provjerava da fajlovi postoje i da dimenzije odgovaraju.

Slike se učitavaju lijeno (`loading="lazy"`, prva je `eager`), sa `srcset` 640/1280.

## Video

Jedan video po proizvodu i jeziku, hostovan na Wistia (javni `hashed_id`, nisu tajne). Fajlovi videa ne idu u repo (izvor: `videos/` van repoa); u repou su samo ID-evi i posteri.

1. `config/how_it_works.php`, ključ `video`: `provider` (`wistia`), `ids` po jeziku videa (`sr`, `en`, `sl`, `mk`), `locale_map` (lokal sajta u jezik videa: `bs`, `hr` i `sr-Cyrl` koriste `sr`; `en`, `sl`, `mk` svoj) i `fallback` (`en`) za lokal koji nije u mapi. Prazan `ids` ili neispravan ID prikazuje "Video uskoro", bez iframea, skripte i CSP zaglavlja.
2. Poster: `public/brand/video/<proizvod>-<jezik>-poster.jpg` (960x540, kopija postera iz `videos/<proizvod>/`, smanjena sa `sips -Z 960`). Lokalna slika, pa se prije klika ne šalje nijedan zahtjev ka Wistia.
3. Atribucija muzike (CC BY 4.0) je ispod playera (`how_it_works.video_music`, naslov numere u `video.music`). Tačan tekst i uslovi: `videos/MUSIC-LICENSES.md`.
4. Opcionalno `HOW_IT_WORKS_TRANSCRIPT` (https URL ili putanja). Titlovi su ugrađeni u sliku videa; Wistia titlovi postoje samo ako su uploadovani.
5. `php artisan config:clear` (ili ponovni deploy ako je konfiguracija keširana).

Ponašanje: do klika nema iframea ni zahtjeva ka Wistia (poster je lokalan). Klik pravi iframe `https://fast.wistia.net/embed/iframe/<id>?autoPlay=true`. CSP: stranica sa videom dobija `Content-Security-Policy: frame-src https://fast.wistia.net`, i ništa više. Provjereno u headless Chromeu (net-log, 2026-12-14): učitavanje embed URL-a traži `fast.wistia.net` (iframe dokument i skripte), `fast.wistia.com` (m3u8 manifest), `embed-cloudfront.wistia.com` (HLS segmenti), `distillery.wistia.com` i `pipedream.wistia.com` (telemetrija), `app.wistia.com` i `browser.sentry-cdn.com` (iz iframea). Svi ti zahtjevi dolaze iz dokumenta unutar iframea, na koji se CSP stranice-roditelja ne primjenjuje, pa script-src/connect-src/media-src/img-src na našoj stranici nisu potrebni. Ako se ikad pređe na `wistia-player` web komponentu (skripte direktno na našoj stranici), tada bi trebalo dodati script-src, connect-src, media-src i img-src za te hostove. YouTube je i dalje podržan u komponenti (`provider="youtube"`, `frame-src https://www.youtube-nocookie.com`); middleware ispisuje samo hostove providera koji su stvarno prikazani. Postojeća CSP politika se samo proširi, nikad ne zamijeni.

Komponenta: `<x-video-embed provider="wistia" :id="$id" :title="$title" :poster="$url" :credit="$text" :lang="app()->getLocale()" />`. Wistia ID ima 10 malih slova/cifara, YouTube 11 znakova.

## SEO

Naslov, opis, canonical, Open Graph i Twitter meta u pogledu; `HowTo` JSON-LD za obje publike (koraci sa slikama); ruta je u sitemapu i linkovana iz navigacije i podnožja početne. OG slika je `brand/icon-512.png`; zamijenite je posebnom 1200x630 PNG slikom kad postoji (WebP nije pouzdan za OG).

## Poziv na akciju

Trenutno nema javne registracije ordinacija niti javnog demoa, pa CTA vodi na prijavu osoblja, dodavanje ordinacije u imenik, portal i imenik. Kad se uvede registracija ili demo, zamijenite linkove u `how-it-works.blade.php` (sekcija `hiw-cta`).
