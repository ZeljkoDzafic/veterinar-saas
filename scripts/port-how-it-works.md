# Prenos stranice "Kako radi" u drugi Laravel repo

Referenca: grana `feat/how-it-works` u `veterinar-saas` (sve putanje su u `platform/`). Cilj je isti dizajn i ista struktura u svim proizvodima.

## 1. Kopirajte fajlove
```
config/how_it_works.php
app/Http/Controllers/Public/HowItWorksController.php
app/Http/Middleware/VideoEmbedCsp.php
app/View/Components/VideoEmbed.php
resources/views/components/video-embed.blade.php
resources/views/public/how-it-works.blade.php
public/brand/{video-embed.js,video-embed.css,how-it-works.css}
lang/{sr,bs,hr,en,sr-Cyrl}/how_it_works.php
tests/Feature/HowItWorksPageTest.php
docs/HOW-IT-WORKS.md  scripts/how-it-works-optimize.mjs
```
`resources/views/components/site/{header,footer}.blade.php`: kopirajte samo ako ih repo nema; inače dodajte link "Kako radi" u postojeću navigaciju i podnožje.

## 2. Prilagodite
- **Tekst**: `lang/*/how_it_works.php`: promijenite naslove, korake, `alt`, FAQ i CTA tako da opisuju samo funkcije tog proizvoda (provjerite u kodu). Nazivi proizvoda i riječ "termin" po `DESIGN-DIRECTIONS-2026-12.md`. Svi lokali moraju imati iste ključeve.
- **Screenshotovi**: snimite iz demo okruženja (bez stvarnih podataka), pustite kroz `scripts/how-it-works-optimize.mjs` (prilagodite `SOURCES`), upišite imena i dimenzije u `config/how_it_works.php`.
- **Brend**: `how-it-works.css` koristi tokene `--mv-*` iz `brand.css`; preimenujte prefiks ili mapirajte tokene na brend proizvoda. Ako repo nema `site.css` (`.top`, `.mv-btn`, `.sec-head`, `.eyebrow`, `.sec-cta`), kopirajte samo ta pravila.
- **Linkovi** u CTA sekciji (`how-it-works.blade.php`) i u `x-site.header`: rute koje u tom proizvodu postoje (portal, prijava, imenik, registracija).
- `og:image`: `brand/icon-512.png` ili bolja slika proizvoda.

## 3. Ožičite
1. `routes/web.php`: `Route::get('/kako-radi', HowItWorksController::class)->name('how-it-works');` (rute i imena ostaju iste u svim proizvodima).
2. `bootstrap/app.php`: dodajte `VideoEmbedCsp::class` u `$middleware->web(append: [...])`. Ako repo već šalje CSP, middleware ga samo proširi sa `frame-src` kad stranica koristi video; provjerite da nema konflikta sa postojećim `frame-src`/`default-src`.
3. Navigacija i podnožje početne: link na `route('how-it-works')`, ključ `app.nav_how` u svih pet `app.php`.
4. Sitemap: dodajte `route('how-it-works')` (u `veterinar-saas` je to `DirectoryPageController::sitemap()`; drugdje u generator sitemapa tog repoa).
5. `.env.example`: `HOW_IT_WORKS_TRANSCRIPT=`. Video: u `config/how_it_works.php` upišite Wistia ID-eve proizvoda, kopirajte posteri u `public/brand/video/` (vidi `docs/HOW-IT-WORKS.md`, odjeljak Video). Preimenujte publike (`practice`/`owner`) u konfiguraciji i pogledu ako proizvod ima druge.

## 4. Provjerite
- `php artisan test --filter=HowItWorks` (prilagodite očekivani broj slika u testu `pageRendersInEveryLocale`).
- `vendor/bin/pint`, `vendor/bin/phpstan analyse` (bez povećanja baselinea).
- Ručno: `/kako-radi?lang=sr|bs|hr|en|sr-Cyrl` na 360 px i 1280 px, svijetla i tamna tema; u DevTools Network prije klika nema zahtjeva ka vanjskim domenama; klik pravi iframe na `fast.wistia.net`, a odgovor ima `frame-src https://fast.wistia.net` samo na toj stranici.

## 5. Iskustva iz prenosa (2026-12-14)
- **CSP već postoji u repou**: `mojpsihoterapeut` (`WebSecurityHeaders`, `default-src 'self'` bez `frame-src`) registrujte `VideoEmbedCsp` PRIJE sigurnosnog middlewarea u `web` grupi, jer unutrašnji middleware prvi vidi odgovor i spoljašnji ne prepisuje postojeći CSP. Repoi koji CSP šalju kao dodatni header (`dental-saas`, `termini-saas`: `SecurityHeaders` sa `replace=false`) dobiju dva CSP headera; pregledač primjenjuje presjek. `autoskola-saas`: globalni `SecurityHeaders` ZAMJENJUJE header i čita atribut zahtjeva `csp_frame_src`, pa `VideoEmbedCsp` tamo postavlja taj atribut.
- **Testovi CSP-a**: provjerite `$response->headers->all('content-security-policy')` (može biti više headera), ne samo `get()`.
- **Šta Wistia stvarno traži** (headless Chrome, net-log): iframe dokument i skripte sa `fast.wistia.net`, manifest sa `fast.wistia.com`, HLS segmenti sa `embed-cloudfront.wistia.com`, telemetrija `distillery.wistia.com` i `pipedream.wistia.com`; sve iz iframea, pa roditeljskoj stranici treba samo `frame-src https://fast.wistia.net`.
- **Posteri**: `sips -s format jpeg -s formatOptions 72 -Z 960 videos/<proizvod>/<proizvod>-<jezik>-poster.jpg --out platform/public/brand/video/...` (oko 55 KB).
- **Imena proizvoda** u lang fajlovima: gdje repo koristi `config('app.name')` (dental, termini, autoskola) koristite `:brand` umjesto upisanog imena.
