# Plan konkurentske pariteta: Moj Veterinar (10. 12. 2026.)

> Ovo je preporuka za ljudski pregled, ne definitivan zaključak. Podaci o konkurenciji potiču iz javnih agregatora i stranica proizvođača (standardna web pretraga, 10. 12. 2026.), mogu biti zastarjeli, nepotpuni ili pristrasni (marketinški opisi, cijene "od"). Sve što nije potvrđeno na primarnom izvoru označeno je **NEPOTVRĐENO**. Regulatorne i pravne tvrdnje (evidencija lijekova, mikročipovi, pasoši, registri) su NEPOTVRĐENE i traže pravnu provjeru po državi.

## 1. Konkurenti i cjenovna sidra

| Proizvod | Segment | Cijena (javno, USD/GBP; NEPOTVRĐENO za 2026) | Izvor |
|---|---|---|---|
| Provet Cloud | Cloud PMS, EU fokus (Core/Pro/Enterprise) | Core oko 99/mj. po veterinaru, Pro oko 129, Enterprise po dogovoru; UK: £99 platforma + £99 po dodatnom vet.; AI dodatak £30/mjesto; neveterinarsko osoblje besplatno | [Capterra UK](https://www.capterra.co.uk/software/137569/provet-cloud), [GetApp](https://www.getapp.com/industries-software/a/provet-cloud/pricing), [Provet](https://www.provet.com/pricing) |
| Shepherd | Cloud PMS sa ugrađenim AI-jem | oko 349/mj. prvi doktor (299 uz Shepherd Pay), +49 po dodatnom; ostalo osoblje besplatno | [Capterra](https://www.capterra.com/p/172485/Shepherd-App/pricing/) |
| Vetspire | Cloud PMS (SAD) | oko 349/mj. po veterinaru na puno radno vrijeme | [Capterra](https://capterra.com/p/187469/Vetspire/) |
| ezyVet (IDEXX) | Cloud PMS, veće klinike | od oko 199/mj. (G2) odnosno oko 260 po korisniku (druga stranica); međusobno nesaglasno | [G2](https://g2.com/products/ezyvet/pricing), [Capterra](https://www.capterra.com/p/99977/ezyVet-Cloud-Vet-Software/) |
| IDEXX Cornerstone | Lokalni server, Windows | od oko 549/mj. | [Capterra](https://www.capterra.com/compare/99976-99977/Cornerstone-Practice-Management-vs-ezyVet-Cloud-Vet-Software) |
| IDEXX Neo | Cloud PMS (SAD) | na upit | [IDEXX vodič](https://software.idexx.com/top-veterinary-software-solutions-a-2026-comparison-guide) |
| PetDesk | Klijentska aplikacija + komunikacija (SAD) | NEPOTVRĐENO | [PetDesk](https://petdesk.com/veterinary-mobile-app), [App Store](https://apps.apple.com/us/app/id631377773) |
| Anolla | Booking za veterinare, prisutan u HR/SI i drugim tržištima; plaćanje po rezervaciji i modulu | NEPOTVRĐENO | [Anolla HR](https://anolla.com/hr/softver-za-veterinare) |

Regionalni pet-owner proizvodi (nađeni pretragom App Store-a, nisu detaljno provjereni): PinPet (Srbija: digitalni zdravstveni karton, ID kartica ljubimca, lokacijske usluge), Pet Pulz (zakazivanje, video konsultacije, podsjetnici na vakcinaciju), Vetzy (online veterinar 24/7). [PinPet](https://apps.apple.com/bb/app/pinpet/id1659410260), [Pet Pulz](https://apps.apple.com/hr/app/pet-pulz/id1671481728?l=hr), [Vetzy](https://apps.apple.com/hr/app/vetzy/id1660207069). Domaći (BiH/Srbija/Crna Gora) specijalizovani PMS za veterinare **nisam našao** standardnom pretragom; to može značiti stvarnu prazninu ili ograničenje pretrage: **provjeriti ručno** (domaći ponuđači, Facebook grupe, komore, inspekcije).

Zaključak o sidru (hipoteza za validaciju): globalni PMS-ovi koštaju oko 100-350 USD po veterinaru mjesečno; regionalna ambulanta sa 1-3 veterinara teško plaća toliko. Sidro za Balkan: **oko 25-60 KM mjesečno po ordinaciji** (u skladu sa cijenama koje je autor već usvojio u termini-saas: 25/49/89 KM), uz 30 dana probe. Ovo je prijedlog, ne istraženo tržišno ponašanje.

## 2. Matrica funkcija

Legenda: ✔ potvrđeno u javnim izvorima, ○ djelimično/NEPOTVRĐENO, ✘ nema. Kolona "Moj Veterinar" je stanje koda iz audita (`docs/AUDIT-2026-12.md`), ne dokazana funkcionalnost.

| Funkcija | Provet | Shepherd | Vetspire | ezyVet/Neo | PetDesk | Moj Veterinar (kod danas) |
|---|---|---|---|---|---|---|
| Klinički karton (SOAP) | ✔ | ✔ | ✔ | ✔ | ✘ | ○ model + Filament resurs, bez testova |
| Vakcinacije + podsjetnici | ✔ | ✔ | ✔ | ✔ | ✔ | ○ servis postoji, scheduler pokvaren |
| Online zakazivanje / app za vlasnike | ✔ | ○ | ○ | ○ | ✔ | ○ javni API + Flutter, bez dokaza |
| Podsjetnici SMS/email | ✔ | ✔ | ✔ | ✔ | ✔ | ○ nedovršeno |
| Kanali Viber/WhatsApp/Telegram | ○ | ○ | ○ | ○ | ○ | ✘ (planirano) |
| Račun, naplata | ✔ | ✔ (Shepherd Pay) | ✔ | ✔ | ○ | ○ model |
| Fiskalizacija BiH/RS/Srbija/HR | ✘ | ✘ | ✘ | ✘ | ✘ | ○ skelet, treba ovjera |
| Zaliha i serije lijekova | ✔ | ✔ | ✔ | ✔ | ✘ | ○ model + servis |
| Receptura / refill | ✔ | ✔ | ✔ | ✔ | ✔ (zahtjev refilla) | ○ model; regulativa NEPOTVRĐENA |
| AI bilješke / scribe | ○ (add-on) | ✔ | ✔ | ○ | ✔ (Scribe) | ✘ (specifikacija VS-010, P3) |
| Telemedicina / video | ○ | ○ | ○ | ○ | ○ | ✘ |
| Dijeljenje kartona uz saglasnost (cross-clinic) | ✘ | ✘ | ✘ | ✘ | ✘ | ○ model `consents`; neprovjereno |
| Javni direktorijum + hitni tok | ✘ | ✘ | ✘ | ✘ | ○ (provider directory) | ○ postoji, ima sigurnosne nalaze |
| Farma / veće životinje / teren | ○ | ○ | ○ | ✔ (ezyVet) | ✘ | ✘ |
| Više jezika (bs/sr/hr/sl/mk) | ○ | ✘ | ✘ | ○ | ✘ | ○ (ARB bs/en; lang paketa nema) |
| Lokalna cijena i podrška na jeziku | ✘ | ✘ | ✘ | ✘ | ✘ | cilj |

## 3. Gap i diferencijatori

**Gap (šta moramo da ne bismo djelovali nezrelo):** pouzdan karton + vakcinacioni raspored sa podsjetnicima, termini bez preklapanja, račun sa stavkama usluga i lijekova, zaliha sa rokom trajanja, aplikacija/portal za vlasnika, sigurnosna osnova (tenant izolacija, audit, MFA), jezici regije.

**Diferencijatori za Balkan (procjene, validirati):**
1. Cijena i jezik: cijena prilagođena regiji, srpska latinica/bosanski/hrvatski/makedonski/slovenski, podrška lokalno.
2. Viber/WhatsApp/Telegram podsjetnici sa evidencijom pristanka (globalni proizvodi ih fokusirano ne nude; Viber Business ima minimum koji treba ugraditi u cijenu, NEPOTVRĐENO za 2026).
3. Fiskalizacija po jurisdikciji, kad bude ovjerena (nijedan globalni konkurent je ne nudi, a lokalna regulativa je NEPOTVRĐENA).
4. Javni direktorijum + hitni tok + dežurstva (vlasnik pronalazi ordinaciju koja radi sada).
5. Portabilni karton uz saglasnost vlasnika (prelazak kod drugog veterinara, putovanje) i prijenos vlasništva.
6. Terenske posjete i farme (putno vrijeme, adresa) — većina malih ordinacija u regiji ima mješovitu praksu (NEPOTVRĐENO, validirati sa korisnicima).
7. Privatnost i audit (RLS, audit koji se upisuje), kad se zaista implementira.

## 4. Prioriteti

### P0 (preduslov za pilot i bilo kakav javni nastup)
- Sigurnosna osnova: ispravan RLS (set_config po zahtjevu, FORCE, test da svaka tenant tabela ima RLS), uklanjanje povjerenja u `X-Organization-ID`, audit upis + test, MFA za osoblje, istek tokena + throttling.
- Javni hitni tok: nepogađajući ID/token za status, bez prihvatanja tuđih `animal_id/owner_id`, bez koordinata u queue payloadu, throttling; hitni brojevi po državi provjereni.
- Repo zdravlje: CI zelen (ispravne putanje, gitleaks, schema-drift usklađen), Pint/PHPStan čisti, test minimum, `deploy:check` koji puca i `docs/DEPLOYMENT.md`.
- Jezik: srpska latinica kao zadana, `sr` nikad ćirilica, `sr-Cyrl` samo eksplicitno.
- Brend i PWA osnove (ime, manifest, ikone, email potpisi).
- Fiskalni sloj fail-closed (sve jurisdikcije isključene, neutralna stavka "Usluga").

### P1 (paritet sa PMS-ovima za male ordinacije)
- Planovi/trial/limiti (`EntitlementService` fail-closed na Free), cjenovnik.
- Kaskada podsjetnika (Telegram/Viber/WhatsApp/SMS/email) sa opt-in evidencijom pristanaka; podsjetnici na revakcinaciju kao glavni tok.
- Booking limiti, samootkazivanje, lista čekanja; ICS feed.
- Kartoni: čip/pasoš polja, alergije, težina kroz vrijeme, prilozi/slike; vlasnik sa više životinja, životinja sa više vlasnika, prijenos.
- Receptura i evidencija lijekova (regulatorni zahtjevi NEPOTVRĐENI), račun sa stavkama usluga i lijekova povezan sa zalihom.
- Brisanje naloga + izvoz podataka vlasnika, retention dry-run.
- Android/PWA hardening, Flutter test i analyze.

### P2 (diferencijacija)
- Farme/veće životinje, terenske posjete, putno vrijeme.
- Depoziti, paketi/bonovi, programi vjernosti.
- Cross-clinic dijeljenje kartona uz saglasnost sa UX-om za vlasnika.
- AI nacrt bilješke (samo nacrt, nikad dijagnoza; ustav §1), telemedicina.
- BUDUĆE: povezivanje sa registrom i čipovima (regulatorni okvir NEPOTVRĐEN).
- Računovodstveni izvoz, naplata kartice (Monri) i povrat depozita.
