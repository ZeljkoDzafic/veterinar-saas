# Specifikacija 004: Konkurentski paritet i sigurnosna osnova

Status: nacrt za pregled. Izvori: [docs/AUDIT-2026-12.md](../../../docs/AUDIT-2026-12.md), [docs/PARITY-PLAN.md](../../../docs/PARITY-PLAN.md). Nastavlja 001, 002 i 003; ne zamjenjuje ih. Ustav je normativan. Sve pravne i regulatorne tvrdnje (evidencija lijekova, mikročipovi, pasoši, registri, hitni brojevi, fiskalizacija) su NEPOTVRĐENE do provjere stručnjaka po državi.

## Cilj

Dovesti Moj Veterinar iz stanja "kostur sa šemom" u stanje u kojem pilot ordinacija sa sintetičkim podacima može sigurno raditi: dokazana tenant izolacija, ispravan hitni tok, zelen CI i release gate, jezik regije i vlastiti brend, a zatim paritet funkcija sa PMS-ovima za male ordinacije.

## Scenariji (po paketima)

### PK-A Sigurnosna osnova (P0)
- A1: Tenant se određuje isključivo iz autentikovanog korisnika i dokazanog članstva; zaglavlje `X-Organization-ID` se prihvata samo ako korisnik pripada toj ordinaciji.
- A2: RLS je aktivan: svaki zahtjev postavlja `app.current_organization_id` kroz `set_config(..., true)` u transakciji; svaka tenant tabela ima RLS; test to dokazuje.
- A3: Audit upis za čitanje osjetljivih modela, append-only; test dokazuje upis i zabranu UPDATE/DELETE.
- A4: MFA (TOTP) za osoblje; Sanctum tokeni ističu; throttling na javnim i auth rutama.
- A5: Javni hitni tok: status po nepogađajućem tokenu, bez tuđih `animal_id/owner_id`, bez koordinata u queue payloadu, uz throttle. Telefon hitne se prikazuje prije svakog koraka (Ustav §1, §8).
- A6: Portal OTP izvan `auth:sanctum` grupe, OTP hash-iran, poređenje konstantnog vremena, istek i throttle.

### PK-B Operativna spremnost (P0)
- B1: CI zelen (Pint, PHPStan, testovi, gitleaks, schema drift); B2: `deploy:check` koji puca sa nenultim kodom i `docs/DEPLOYMENT.md`; B3: test razrješivosti binding-a i zaštita od dvostrukih listenera; B4: CHANGELOG.
- B5: Fiskalni sloj fail-closed: sve jurisdikcije isključene dok vlasnik ne potvrdi sandbox; račun nosi neutralnu stavku "Usluga".
- B6: Srpska latinica zadana, `sr` nikad ćirilica; `sr-Cyrl` samo eksplicitno; `SetUiLocale` + Accept-Language + test.

### PK-C Brend (P1)
- Ime "Moj Veterinar", šumsko zelena + topla pješčana/narandžasta, zaobljeni oblici, line-art siluete životinja, tamni mod, WCAG AA, Filament tema, PWA manifest i ikone.

### PK-D Paritet funkcija (P1)
- D1: Planovi/trial/limiti (`EntitlementService`, fail-closed na Free). D2: Kaskada podsjetnika sa opt-in evidencijom (Telegram/Viber/WhatsApp/SMS/email), prioritet revakcinacija. D3: Booking limiti, samootkazivanje, lista čekanja, ICS. D4: Kartoni (čip, pasoš, alergije, težina, prilozi), više vlasnika i prijenos. D5: Receptura i evidencija lijekova (NEPOTVRĐENO regulatorno), račun sa stavkama lijekova povezan sa zalihom. D6: Brisanje naloga i izvoz podataka; retention dry-run. D7: Android/PWA hardening.

### PK-E Diferencijacija (P2)
- Farme/veće životinje, terenske posjete (putno vrijeme, adresa bez trajnog čuvanja koordinata), depoziti, paketi/bonovi, cross-clinic dijeljenje uz saglasnost, AI nacrt (nikad dijagnoza), BUDUĆE: registar/čipovi.

## Obavezni checklist (Ustav §8) za cijeli paket

| Stavka | Opis |
|---|---|
| Scenario | Gore, po paketu |
| Pravilo autorizacije | Tenant iz članstva (A1); `platform_admin` bez implicitnog čitanja kliničkih podataka; vlasnik samo svoje životinje; osoblje po ulozi i licenci |
| Model podataka | Postojeće tabele; nove: planovi/entitlements, consent_channels (pristanci po kanalu), reminder_deliveries, deletion_requests; nijedna ne čuva koordinate |
| Audit događaj | `auth.mfa.enabled`, `tenant.switched`, `emergency.created`, `owner.exported`, `owner.deleted`, `consent.channel.granted/revoked` |
| Acceptance test | Po zadatku u tasks.md; svaka nova/izmijenjena tenant tabela ima test tenanta A naspram B (HTTP i DB) |
| Plan migracije | Aditivno; RLS politike i `db/schema.sql` snimak u istom commitu; nema destruktivnih promjena bez ADR-a |

## Van opsega
Izmjena stack-a (Laravel 11/Filament 3.3 naspram dokumentovanog 12/4: odluka za ADR), pravne tvrdnje, stvarna integracija registra, produkcijski podaci.
