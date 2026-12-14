# Stranica "Kako radi" (/kako-radi)

Javna stranica sa koracima za dvije publike (ordinacija, vlasnik/farmer), videom, pozivom na akciju i FAQ. Referentna implementacija; ista struktura se prenosi u ostale proizvode (`scripts/port-how-it-works.md`).

## Šta gdje živi

| Dio | Putanja (u `platform/`) |
|---|---|
| Ruta `how-it-works` | `routes/web.php`, `app/Http/Controllers/Public/HowItWorksController.php` |
| Pogled | `resources/views/public/how-it-works.blade.php` |
| Tekstovi (sr, bs, hr, en, sr-Cyrl) | `lang/<locale>/how_it_works.php`, link u meniju: `app.nav_how` |
| Konfiguracija | `config/how_it_works.php` |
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

Video se hostuje na YouTubeu; u repo ne idu video fajlovi (vidi `marketing/README.md`), nego skripta/titlovi/manifest u `marketing/videos/`.

1. Postavite ID (11 znakova, ne cijeli URL) u `.env`: `HOW_IT_WORKS_VIDEO_PRACTICE=...` i `HOW_IT_WORKS_VIDEO_OWNER=...`. Poseban video za jezik: `HOW_IT_WORKS_VIDEO_PRACTICE_EN`, `..._SR`, `..._BS`, `..._HR`, `..._SR_CYRL` (isto za `OWNER`); on ima prednost nad zadanim.
2. Opcionalno link na transkript/titlove: `HOW_IT_WORKS_TRANSCRIPT_PRACTICE`, `HOW_IT_WORKS_TRANSCRIPT_OWNER`. Titlovi se na YouTubeu postavljaju uz video; plejer ih uključuje (`cc_load_policy=1`).
3. `php artisan config:clear` (ili ponovni deploy ako je konfiguracija keširana). Prazan ili neispravan ID prikazuje "Video uskoro", bez iframea, skripte i CSP zaglavlja.
4. Upišite video u `marketing/videos/manifest.md`.

Ponašanje: do klika se ne šalje nijedan zahtjev ka Googleu (nema iframea; poster je lokalna slika). Klik pravi iframe na `youtube-nocookie.com`. Stranica sa validnim ID-em dobija `Content-Security-Policy: frame-src https://www.youtube-nocookie.com`; stranice bez videa ga ne dobijaju. Postojeća CSP politika se samo proširi, nikad ne zamijeni (portal ima vlastitu i ne smije koristiti komponentu bez dopune njegove politike).

Komponenta se može koristiti i na drugim stranicama: `<x-video-embed :id="$id" :title="$title" :poster="$url" :transcript="$url" :lang="app()->getLocale()" />`.

## SEO

Naslov, opis, canonical, Open Graph i Twitter meta u pogledu; `HowTo` JSON-LD za obje publike (koraci sa slikama); ruta je u sitemapu i linkovana iz navigacije i podnožja početne. OG slika je `brand/icon-512.png`; zamijenite je posebnom 1200x630 PNG slikom kad postoji (WebP nije pouzdan za OG).

## Poziv na akciju

Trenutno nema javne registracije ordinacija niti javnog demoa, pa CTA vodi na prijavu osoblja, dodavanje ordinacije u imenik, portal i imenik. Kad se uvede registracija ili demo, zamijenite linkove u `how-it-works.blade.php` (sekcija `hiw-cta`).
