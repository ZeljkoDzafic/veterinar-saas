# Istraživačke odluke

## Vrste i rase umjesto odontograma

Za razliku od stomatologije gdje je odontogram centralni klinički model, veterinarstvo koristi **vrste i rase** sa referentnim vitalnim parametrima. To omogućava validaciju unosa (npr. 400kg mačka se hvata pri unosu), automatsko doziranje lijekova po kg, i specifične protokole vakcinacije. Rase su organizirane u hijerarhiju: vrsta → rasa → veličinska kategorija.

## SOAP bilješke sa šablonima po vrsti posjete

Veterinari koriste SOAP format, ali šabloni variraju po tipu posjete: wellness, vaccination, surgery, emergency, hospitalization, recheck. Svaki šablon ima preddefinirana polja u S/O/A/P sekcijama. To ubrzava dokumentaciju i osigurava konzistentnost.

## Anestezija i kirurgija kao posebni zapisi

Za razliku od stomatologije gdje su procedure dijele odontograma, veterinarstvo zahtijeva **posebne, potpuno strukturirane zapise** za anesteziju (ASA status, monitoring, protokoli) i kirurgiju (procedura, tehnička, komplikacije). Oba su potpisana, nepromjenjiva, sa verzionisanjem — ključno za medicinsko-pravnu zaštitu.

## Hospitalizacija = kennel board + progress notes + fluidoterapija

Hospitalizacija nije samo "termin koji traje duže". To je kompleksni workflow: kennel management (koja životinja u kojem kenu), vitalni parametri na intervalima (1-6h), CRI (constant rate infusion) kalkulacije, kompatibilnost lijekova, trend alerti. Ovo zahtijeva poseban data model i UI.

## Vakcinacija = protokol + batch + certifikat

Vakcinacija nije samo "usluga". Svaka doza ima: naziv, proizvođač, batch, rok trajanja, aplikacijski put, sljedeći rok (izračunat iz protokola po vrsti), digitalni certifikat za vlasnika (putovanje, boarding, izložbe), automatski podsjetnici. Batch tracking omogućava identifikaciju svih životinja primljenih s problematičnim batch-em.

## Vrsta usluge utječe na booking resurse

Booking u veterinarstvu ima specifične tipove usluga koji zahtijevaju razne resurse:
- `consultation` — veterinarian + exam room
- `surgery` — surgeon + anesthesiologist + surgery room + equipment
- `hospitalization` — vet + tech + hospitalization room/kennel + monitoring equipment
- `emergency` — dostupni vet + triage room (rezervisani slotovi)
- `imaging` — vet/tech + imaging room + equipment
- `dental` — vet + dental room + dental unit

Availability engine mora razumjeti ove kombinacije.

## Dežurstvo za hitne slučajeve

Veterinarska hitna služba radi 24/7/365. Dežurne smjene (`emergency_duty_shifts`) su intervali dostupnosti lokacije/tima, ne usluge u cjenovniku. Modelovanje kao intervala omogućava prirodno uklapanje u isti pozitivni/negativni model dostupnosti. Rezervisani hitni slotovi (`services.emergency_reserve_slots_per_day`) ostaju vezani za uslugu.

## Zatvaranja i odsustva kao prvoklasni negativni intervali

Isto kao u stomatologiji — zatvaranje ordinacije i odsustvo veterinara su prvoklasni negativni intervali koji generišu reschedule workflow i audit trag kad pogode postojeći termin. Nikad tiho otkazivanje.

## Govoreni jezik odvojen od UI locale

`users.locale` određuje jezik korisničkog interfejsa. `provider_languages` i `location_languages` opisuju jezik na kojem veterinarian/lokacija pruža uslugu. Vlasnik može imati UI na engleskom, a tražiti uslugu na njemačkom.

## Inventar sa doziranjem po kg i batch tracking

Veterinarski inventar zahtijeva: doziranje po kg (automatski izračun na osnovu težine životinje), batch tracking (za vakcine i lijekove), rok trajanja alerti, kontrolisane supstancne (opioidi, anesteetici), kompatibilnost lijekova u CRI.

## Multi-species practice

Jedna ordinacija može tretirati psa, mačke, ekskotične, konje, poljoprivredne životinje. Svaka vrsta ima svoje protokole, parametre, opremu. Direktorijum mora filtrirati po vrsti. Klinički zapis mora validirati vitalne parametre po vrsti.

## AI trijaža za životinje — specifične crvene zastavice

Crvene zastavice su drugačije od stomatologije: GDV (gastric dilatation-volvulus), anafilaksija, disneja (teško disanje), urinarni zator (mačke), hitne porođajne komplikacije (distocija), toksičnosti, traumatički urinarni zator, hitna anemija. AI mora prepoznati ove simptome i odmah usmjeriti na hitnu liniju.

## Digitalni vakcinalni certifikati

Vlasnici trebaju PDF/QR certifikate za putovanje, boarding, izložbe, granično prelazak. Certifikat sadrži: životinja, vlasnik, vakcine sa datumima i batch brojevima, veterinarian potpis, QR kod za verifikaciju.