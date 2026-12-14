# Javni cjenovnik (/cijene)

Stanje: 2026-12-14. Ovaj dokument je preporuka za ljudski pregled, ne konačna odluka.

## Gdje se mijenjaju cijene

- **Cijene**: isključivo `platform/config/pricing.php` (`plans.<plan>.price` po valuti `BAM`/`EUR`). Stranica `/cijene`, komponenta `<x-pricing.plans>` i platform widget čitaju samo odatle.
- **Limiti i funkcije**: `platform/config/plans.php` (ADR-0020). Cijenovnik ih samo čita preko `plan_code`; brojevi se ne ponavljaju u `pricing.php` (test `limitsAreReadFromPlansConfigAndNeverDuplicated`).
- **Nazivi planova**: `lang/<locale>/plans.php` (`names`); stranica ne dodaje svoje nazive. Sufiks "(primjer)" se na javnoj stranici ne ispisuje, nego je zamijenjen napomenom "Primjer strukture plana".
- **Šema** `config/pricing.php`: `currencies`, `default_currency` (po jeziku), `period`, `recommended` (kôd plana ili `null`), `publish_proposed` (`PRICING_PUBLISH_PROPOSED`, zadano `false`), `contact_email` (`SALES_CONTACT_EMAIL`), `cta_url`, `show_limits`, `show_entitlements`, `plans` (`plan_code`, `price`, `extra_location`, `trial_days`, `proposed`).
- **Platform admin**: widget "Cjenovnik (samo pregled)" na početnoj stranici panela `/platform` (plan, cijena iz configa, broj organizacija na planu). Samo čitanje.

## Šta je odlučeno

Stanje 2026-12-14: cijene u `platform/config/pricing.php` su PREPORUKA za vlasnika iz `CIJENE-TRZISTE-2026-12.md` (analiza tržišta, izvori s datumom), koju je vlasnik potvrdio instrukcijom "stavi cijenu" (2026-12-14). To nije konačna poslovna odluka i podložno je promjeni. Moj Veterinar: basic 39 KM (20 EUR), standard 79 KM (40 EUR), group 179 KM (92 EUR) mjesečno; probni period i dodatna lokacija: nema (`null`). Cijene su oko 15-30% ispod najbližih javnih evropskih cijena; lokalni (BiH/region) konkurenti nemaju javne cijene. EUR je zaokruženi ekvivalent (1 EUR = 1,95583 KM). PDV: ne tvrdi se da su iznosi sa ili bez PDV-a; stranica ima samo neutralnu napomenu (`tax_note`). Nazivi planova nisu mijenjani. Limiti u planovima ostaju PRIMJERI/preporuka i ne provode se dok je zastavica isključena (vidi "Provođenje limita").

## Šta je otvoreno

- Potvrda ili korekcija preporučenih cijena, preporučeni plan (`recommended`, ostaje `null`), dodatna lokacija (nije naplativa).
- Konačni limiti i sadržaj planova.
- PDV/fiskalni tretman: stranica ispisuje samo neutralnu napomenu iz `lang/<locale>/pricing.php` (`tax_note`). [PROVJERA] tekst i tvrdnje prije objave.
- `SALES_CONTACT_EMAIL`: bez njega se dugme "Javite nam se" ne prikazuje.

## Ponašanje kad cijena nije postavljena

Plan sa `price` null (npr. ako se cijena ukloni) se prikazuje sa "Cijena na upit", bez broja, uz napomenu da su cijene u pripremi. Schema.org `Offer` se emituje samo za plan kojem je cijena postavljena u valuti stranice.

## Provođenje limita (enforcement)

Zastavica `PLAN_ENTITLEMENTS_ENABLED` je zadano **isključena**: dok je isključena, `EntitlementService` ne provodi nijedan limit i nijedna funkcija se ne zaključava (ADR-0020). Zbog toga UI tekst cjenovnika koristi neutralnu formulaciju "Uključeno u plan" i ne tvrdi da je limit proveden. Prikazuju se samo limiti i funkcije koje kod zaista provjerava (`show_limits`, `show_entitlements` u `config/pricing.php`). Funkcije `warehouses`, `groups` i `directory_priority` iz `config/plans.php` se namjerno ne navode jer ih kod ne provjerava kroz `EntitlementService::can` za pojedinu funkciju.

## Jezici i navigacija

`sr` (zadano), `bs`, `hr`, `en`, `sr-Cyrl` (isti skup kao ostatak sajta). Link "Cijene" je u zaglavlju i podnožju, a `/cijene` je u `/imenik/sitemap.xml`.
