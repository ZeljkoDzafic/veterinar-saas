# Javni cjenovnik (/cijene)

Stanje: 2026-12-14. Ovaj dokument je preporuka za ljudski pregled, ne konačna odluka.

## Gdje se mijenjaju cijene

- **Cijene**: isključivo `platform/config/pricing.php` (`plans.<plan>.price` po valuti `BAM`/`EUR`). Stranica `/cijene`, komponenta `<x-pricing.plans>` i platform widget čitaju samo odatle.
- **Limiti i funkcije**: `platform/config/plans.php` (ADR-0020). Cijenovnik ih samo čita preko `plan_code`; brojevi se ne ponavljaju u `pricing.php` (test `limitsAreReadFromPlansConfigAndNeverDuplicated`).
- **Nazivi planova**: `lang/<locale>/plans.php` (`names`); stranica ne dodaje svoje nazive. Sufiks "(primjer)" se na javnoj stranici ne ispisuje, nego je zamijenjen napomenom "Primjer strukture plana".
- **Šema** `config/pricing.php`: `currencies`, `default_currency` (po jeziku), `period`, `recommended` (kôd plana ili `null`), `publish_proposed` (`PRICING_PUBLISH_PROPOSED`, zadano `false`), `contact_email` (`SALES_CONTACT_EMAIL`), `cta_url`, `show_limits`, `show_entitlements`, `plans` (`plan_code`, `price`, `extra_location`, `trial_days`, `proposed`).
- **Platform admin**: widget "Cjenovnik (samo pregled)" na početnoj stranici panela `/platform` (plan, cijena iz configa, broj organizacija na planu). Samo čitanje.

## Šta je odlučeno

Ništa: nijedna cijena za Moj Veterinar nije odluka vlasnika proizvoda. Planovi `basic`, `standard` i `group` u `config/plans.php` su PRIMJERI (`example => true`), a `pilot` je plan bez ograničenja za postojeće ambulante i ne prikazuje se na javnoj stranici.

## Šta je otvoreno

- Cijene po planu (BAM/EUR), dodatna lokacija, probni period, preporučeni plan (`recommended`).
- Konačni limiti i sadržaj planova.
- PDV/fiskalni tretman: stranica ispisuje samo neutralnu napomenu iz `lang/<locale>/pricing.php` (`tax_note`). [PROVJERA] tekst i tvrdnje prije objave.
- `SALES_CONTACT_EMAIL`: bez njega se dugme "Javite nam se" ne prikazuje.

## Ponašanje dok cijena nije odlučena

Plan se prikazuje sa "Cijena na upit", bez broja, uz napomenu da su cijene u pripremi. Schema.org `Offer` se emituje samo za plan kojem je cijena postavljena u valuti stranice.

## Provođenje limita (enforcement)

Zastavica `PLAN_ENTITLEMENTS_ENABLED` je zadano **isključena**: dok je isključena, `EntitlementService` ne provodi nijedan limit i nijedna funkcija se ne zaključava (ADR-0020). Zbog toga UI tekst cjenovnika koristi neutralnu formulaciju "Uključeno u plan" i ne tvrdi da je limit proveden. Prikazuju se samo limiti i funkcije koje kod zaista provjerava (`show_limits`, `show_entitlements` u `config/pricing.php`). Funkcije `warehouses`, `groups` i `directory_priority` iz `config/plans.php` se namjerno ne navode jer ih kod ne provjerava kroz `EntitlementService::can` za pojedinu funkciju.

## Jezici i navigacija

`sr` (zadano), `bs`, `hr`, `en`, `sr-Cyrl` (isti skup kao ostatak sajta). Link "Cijene" je u zaglavlju i podnožju, a `/cijene` je u `/imenik/sitemap.xml`.
