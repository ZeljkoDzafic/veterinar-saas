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
5. `.env.example`: `HOW_IT_WORKS_VIDEO_PRACTICE=`, `HOW_IT_WORKS_VIDEO_OWNER=` (i opcione varijante iz `docs/HOW-IT-WORKS.md`). Preimenujte publike (`practice`/`owner`) u konfiguraciji i pogledu ako proizvod ima druge.

## 4. Provjerite
- `php artisan test --filter=HowItWorks` (prilagodite očekivani broj slika u testu `pageRendersInEveryLocale`).
- `vendor/bin/pint`, `vendor/bin/phpstan analyse` (bez povećanja baselinea).
- Ručno: `/kako-radi?lang=sr|bs|hr|en|sr-Cyrl` na 360 px i 1280 px, svijetla i tamna tema; u DevTools Network prije klika nema zahtjeva ka vanjskim domenama; sa ID-em videa klik pravi iframe na `youtube-nocookie.com`, a odgovor ima `frame-src` samo na toj stranici.
