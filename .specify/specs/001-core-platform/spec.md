# Specifikacija: Core veterinarska platforma

## Cilj

Omogućiti veterinarskoj ordinaciji/bolnici da sigurno vodi klinički i operativni rad (životinje, vlasnici, anamneza, vakcinacija, hospitalizacija, anestezija, kirurgija), a vlasniku životinje da pronađe uslugu, zatraži termin i kontrolisano podijeli relevantnu istoriju.

---

## Prioritetne user stories

### US-01 — Ordinacija i lokacije (P0)

Kao vlasnik kreiram ordinaciju/bolnicu, lokacije, radno vrijeme, prostorije (pregledne, operacijske, hospitalizacija) i opremu.

**Acceptance**

- jedna organizacija može imati više lokacija;
- prostorija pripada tačno jednoj lokaciji i ima tip (`exam`, `surgery`, `hospitalization`, `imaging`, `lab`, `treatment`);
- deaktivirana prostorija ne ulazi u nove slotove;
- promjene se audituju.

### US-02 — Veterinar u više ordinacija (P0)

Kao veterinaram imam jedan nalog i odvojene angažmane u više ordinacija/bolnica.

**Acceptance**

- angažman ima period, ulogu (`vet`, `vet_technician`, `surgeon`, `anesthesiologist`, `specialist`), specijalnosti i sedmični raspored;
- prava i podaci se računaju u aktivnom tenant kontekstu;
- rasporedi iz dvije ordinacije mogu se uz saglasnost koristiti za sprečavanje kolizije bez otkrivanja detalja drugoj ordinaciji.

### US-02A — Profesionalni profil veterinara (P1)

Kao veterinaram uređujem svoj profesionalni profil, licence, obrazovanje, fotografiju, biografiju, jezike i stručne kompetencije.

**Acceptance**

- jedan veterinarian ima jedan globalni profesionalni identitet;
- može imati više licenci i certifikata sa dokaznim dokumentima;
- licenca ima regulatora, državu, izdavanje, istek i verifikacioni status;
- kritične tvrdnje nisu javne prije provjere;
- usluge, cijene i raspored vezani su za angažman/ordinaciju, a ne globalni profil;
- veterinarian vidi preview javnog profila i kontroliše neobavezna javna polja;
- istekla ili suspendovana licenca zaustavlja novi javni booking;
- svaka izmjena licence i verifikacije se audituje.

### US-03 — Vlasnik i životinja (P0)

Kao veterinaram vodim evidenciju vlasnika i njihovih životinja sa specifičnim podacima po vrsti.

**Acceptance**

- vlasnik (owner) može imati više životinja;
- životinja ima: vrstu (species), rasu (breed), spol, datum rođenja/starost, mikročip, boju, zimograma (težina, BCS), reproduktivni status;
- kritična alergija/upozorenje je vidljiva na vrhu kartona životinje;
- potpisana bilješka je nepromjenjiva, a korekcija je nova verzija;
- svaki klinički događaj ima autora, ordinaciju, vrijeme i izvor.

### US-04 — Vrste i rase (P0)

Kao administrator definišem vrste, rase, specifične parametre (težina, temperatura, srčana frekvencija, respiratorna frekvencija) i njihove referentne rasponе.

**Acceptance**

- podržane su najmanje: psa, mačke, ptice, gmazovi, sitni ssaki, konji, poljoprivredne životinje, ekskotične;
- rasa pripada vrsti; parametri su po vrsti (ne po rasi);
- referentni rasponi se koriste za validaciju unosa vitalnih parametara;
- promjene se audituju.

### US-05 — Vakcinacija i preventivna zaštita (P0)

Kao veterinaram evidentiram vakcinaciju, deworming, protuparazitske prepate sa batch brojem, rokom trajanja i sljedećim terminom.

**Acceptance**

- vakcina ima: naziv, proizvodjač, batch, rok trajanja, aplikacijski put, valjanost (dana/mjeseci), sljedeći rok;
- automatski izračun sljedećeg roka na osnovu protokola po vrsti;
- upozorenje ako je batch istekao ili pozvan na povlačenje;
- digitalni vakcinalni certifikat za vlasnika (PDF/QR);
- vlasnik dobija podsjetnik (email/SMS/WhatsApp) prije roka.

### US-06 — SOAP bilješke i klinički zapis (P0)

Kao veterinaram pišem SOAP bilješke (Subjective, Objective, Assessment, Plan) sa verzionisanjem.

**Acceptance**

- struktura: S/O/A/P polja + vitalni parametri (težina, temp, HR, RR, CRT, BCS, bol score);
- potpisana bilješka je nepromjenjiva; korekcija = nova verzija sa `supersedes_id`;
- šabloni po vrsti posjete: wellness, vaccination, surgery, emergency, hospitalization, recheck;
- svaka bilješka ima: autor, ordinaciju, vrijeme, status (draft/signed/corrected/entered_in_error).

### US-07 — Anestezija i kirurgija (P0)

Kao veterinaram vodim anestezijski protokol i kirurški zapis sa ASA statusom, monitoringom i oporavkom.

**Acceptance**

- anestezija: ASA status, premedikacija, indukcija, održavanje, analgezija, fluidoterapija, monitoring (EKG, SpO2, ETCO2, TA, temp), komplikacije, oporavak;
- kirurgija: procedura, tehnika, komplikacije, zavoj, drenaža, antibiotik profilaksa, postop plan;
- oba zapisa su potpisana i nepromjenjiva (nova verzija za korekciju);
- vezana za encounter/termin.

### US-08 — Hospitalizacija i kennel management (P1)

Kao veterinaram/tehničar vodim hospitalizaciju sa kennel boardom, vitalnim parametrima, lijekovima i fluidoterapijom.

**Acceptance**

- kennel board: prostorija, krevet/kenel, životinja, stanje, zaduženi veterinarian/tehničar;
- progress notes: vitalni parametri (svaki 1-6h), urine output, appetite, BCS, bol score;
- lijekovi: doziranje po kg, CRI (constant rate infusion), pump settings, kompatibilnost;
- fluidoterapija: tip, brzina, volumen, aditivi, kontrola elektrolita;
- alerti: trendovi (pad temperature, hipotenzija, anurija), due lijekovi;
- discharge summary: zadnja bilješka, preporuke, kontrolni termin.

### US-09 — Booking po kapacitetu i vrsti usluge (P0)

Kao recepcija ili vlasnik pronalazim slot koji ima veterinara, prostoriju i potrebnu opremu za određenu vrstu usluge.

**Acceptance**

- nema dvostrukog bookinga obaveznog resursa;
- PostgreSQL exclusion constraint ili transakcijsko zaključavanje štiti interval;
- usluga ima trajanje, buffer, booking mode (`direct`, `indirect`, `staff_only`, `emergency`, `surgery`, `hospitalization`);
- INDIRECT zahtjev čeka potvrdu ordinacije;
- surgery/hospitalization booking rezervišu prostoriju i tim.

### US-10 — AI trijaža za životinje (P1)

Kao vlasnik opisujem simptome životinje kroz razgovorni upitnik da bi zahtjev bio pravilno usmjeren.

**Acceptance**

- sistem prikazuje da nije riječ o dijagnozi;
- crvene zastavice (GDV, anafilaksija, disneja, traumatički urinarni zator, hitna porođajne komplikacije) nude hitnu uputu i telefonski kontakt;
- AI rezultat je strukturisan: kategorija, hitnost, raspon trajanja, specijalnost, obrazloženje i confidence;
- veterinarian/tehničar potvrđuje/koriguje rezultat;
- model ne dobija nepotrebne identifikacione podatke vlasnika.

### US-11 — Potvrda odnosa i dijeljenje (P0)

Kao vlasnik potvrđujem da sam klijent ordinacije i biram šta ona može vidjeti.

**Acceptance**

- poziv ističe i može se iskoristiti jednom;
- saglasnost je granularna, opoziva i vremenski ograničena;
- ordinacija ne može vidjeti zapis drugog tenanta bez važeće dozvole;
- povlačenje ne briše dokumentaciju koju ordinacija mora čuvati.

### US-12 — Marketplace i javni direktorijum (P1)

Kao vlasnik filtriram ordinacije po usluzi, vrsti životinje, lokaciji, jeziku, dostupnosti i cijeni.

**Acceptance**

- samo verifikovani profili mogu biti javni;
- cijena može biti fiksna, "od–do" ili "procjena nakon pregleda";
- recenziju ostavlja samo vlasnik sa završenom posjetom;
- ranking ne koristi osjetljive zdravstvene podatke životinje.

### US-13 — Javni direktorijum i geo pretraga (P1)

Kao vlasnik ili stranac tražim ordinaciju blizu sebe, po vrsti životinje, usluzi, jeziku i radnom vremenu.

**Acceptance**

- pretraga radi bez naloga i bez GPS dozvole (ručni unos grada je obavezna alternativa);
- rezultat sadrži distancu, radno vrijeme, jezike i vrste životinja koje ordinacija tretira;
- "otvoreno sada" se računa u timezone-u lokacije;
- koordinate vlasnika se ne čuvaju ni ne loguju;
- lokacija bez geokodirane adrese ili bez radnog vremena ne ulazi u geo pretragu;
- ranking ne koristi zdravstvene podatke;
- sponzorisani rezultat je označen.

### US-14 — Hitna veterinarska intervencija (P0)

Kao vlasnik sa akutno bolesnom životinjom odmah dobijam kontakt najbliže dežurne ordinacije/bolnice. P0 je zato što `constitution.md` §1 traži jasan poziv na neposredan kontakt sa veterinarskom hitnom službom.

**Acceptance**

- hitni kontakt je dostupan bez prijave;
- prikazuje se telefon prije bilo kakvog booking koraka;
- crvena zastavica iz trijaže vodi na hitnu uputu, ne na obični booking;
- dežurna smjena može preći ponoć;
- nepublikovana smjena nije javna;
- ako nijedna ordinacija u radijusu nije dežurna, sistem širi radijus i prikazuje javni broj hitne pomoći, nikad prazan ekran;
- rezervisani hitni slotovi nisu dostupni javnom bookingu;
- hitno rutiranje se evidentira bez identifikacionih podataka vlasnika.

### US-15 — Radno vrijeme, godišnji odmor i odsustva (P0)

Kao vlasnik definišem radno vrijeme lokacija, godišnji odmor ordinacije i odsustva veterinara.

**Acceptance**

- lokacija ima radno vrijeme po danu sedmice sa više intervala i periodom važenja;
- zatvaranje može biti za jednu lokaciju ili cijelu organizaciju;
- zatvaranje sa `blocks_booking` uklanja slotove iz javne pretrage;
- kreiranje zatvaranja preko postojećih potvrđenih termina prikazuje listu pogođenih termina i zahtijeva eksplicitnu odluku, a sistem nikad tiho ne otkazuje;
- vlasnik dobija obavještenje;
- odsustvo u jednoj ordinaciji drugoj se prikazuje samo kao neproziran "zauzeto" i to samo uz saglasnost veterinara;
- javni profil ne otkriva razlog odsustva;
- praznici su podatak po državi/entitetu, ne hardkod.

### US-16 — Jezici usluge (P1)

Kao strani vlasnik filtriram ordinacije po jeziku na kojem mogu dobiti uslugu.

**Acceptance**

- jezik se vodi na nivou veterinara i lokacije;
- nivo znanja je native/fluent/professional/basic;
- razdvojeno je samodeklarisano od verifikovanog i to je javno vidljivo;
- jezik je filter, ne plaćeni boost;
- UI locale je odvojen od jezika usluge;
- klinički zapis se ne prevodi automatski.

---

## Funkcionalni zahtjevi

- FR-001: tenant kontekst na svakom ordinacijskom zahtjevu.
- FR-002: role + permission + relationship-based access.
- FR-003: upravljanje vlasnikom i životinjom i deduplikacija bez automatskog spajanja.
- FR-004: klinički zapis: SOAP, anestezija, kirurgija, hospitalizacija, vakcinacija.
- FR-005: kalendar po lokaciji, prostoriji i pružaocu.
- FR-006: direktni i indirektni booking sa tipovima usluga (surgery, hospitalization, emergency).
- FR-007: cjenovnik i fakturisanje spremno za lokalnu fiskalizaciju kroz adaptere.
- FR-008: SMS, email i opcioni WhatsApp podsjetnici (vakcinacija, termini, lijekovi).
- FR-009: vlasnički portal i porodični profili (više životinja po vlasniku).
- FR-010: saglasnosti, export i audit.
- FR-011: lokalizacija bs/sr/hr/sl/mk/en, latinica i ćirilica.
- FR-012: API i webhook sloj za laboratorije, finansije, apoteke i državne sisteme (veterinarska uprava).
- FR-013: profesionalni profil veterinara sa fotografijom, biografijom, obrazovanjem, jezicima i verifikovanim dokazima.
- FR-014: više licenci po veterinaru, rokovi važenja, upozorenja i workflow suspenzije.
- FR-015: field-level pravila vidljivosti za javne, vlasničke, ordinacijske i interne podatke.
- FR-016: geokodiranje javnih adresa lokacija i radijus pretraga bez čuvanja koordinata vlasnika.
- FR-017: javni direktorijum sa filtriranjem po vrsti životinje, usluzi, gradu, jeziku, radnom vremenu i hitnim slučajevima.
- FR-018: radno vrijeme lokacije i raspored angažmana kao osnova availability enginea.
- FR-019: zatvaranja ordinacije i odsustva veterinara sa reschedule workflowom za pogođene termine.
- FR-020: dežurni raspored, rezervisani hitni slotovi i hitno rutiranje bez prijave.
- FR-021: jezici usluge sa nivoom znanja i statusom verifikacije, odvojeni od UI locale.
- FR-022: cross-practice busy mask bez otkrivanja razloga odsustva.
- FR-023: vrste i rase sa referentnim vitalnim parametrima za validaciju.
- FR-024: digitalni vakcinalni certifikati i podsjetnici.
- FR-025: inventar lijekova sa doziranjem po kg, batch tracking, rok trajanja.

---

## Nefunkcionalni zahtjevi

- dostupnost MVP-a 99,5%, cilj v1 99,9%;
- p95 API odgovor ispod 400 ms bez velikih fajlova;
- RPO 15 min, RTO 4 h u MVP-u;
- enkripcija u tranzitu i mirovanju;
- MFA za osoblje, obavezno za privilegovane uloge;
- WCAG 2.2 AA za portal i ključne booking tokove;
- potpuna auditabilnost čitanja osjetljivih podataka;
- backup restore test najmanje kvartalno;
- javni direktorijum keširljiv 60 s uz rate limit, medicinski odgovori ostaju `no-store`;
- p95 geo pretrage ispod 300 ms na nivou države.

---

## Edge cases

- vlasnik bez emaila ili pametnog telefona;
- dupli profil vlasnika ili životinje;
- životinja bez mikročipa;
- veterinaru prestao angažman, ali istorijski potpis ostaje;
- hitan pristup bez prethodne saglasnosti;
- termin prelazi radno vrijeme ili koristi dvije prostorije;
- serija termina za hemoterapiju/kemoterapiju;
- plan terapije kroz više ordinacija (referral);
- opozvana saglasnost tokom otvorene sesije;
- upload zaraženog ili nečitljivog fajla;
- prelaz na zimsko/ljetnje računanje vremena tokom termina ili dežurstva;
- dežurna smjena koja prelazi ponoć;
- zatvaranje kreirano preko potvrđenih termina;
- vlasnik bez GPS dozvole ili sa netačnom lokacijom;
- lokacija bez geokodirane adrese ili bez radnog vremena;
- nijedna dežurna ordinacija u radijusu;
- veterinarian na odmoru u jednoj, aktivan u drugoj ordinaciji;
- vida životinja (psa/mačka) vs. velika životinja (konji, goveda) - različiти protokoli;
- ekskotične vrste sa specifičnim potrebama;
- batch vakcine pozvan na povlačenje - identifikacija svih primljenih životinja;
- anestezijski rizik (ASA 4-5) - poseban protokol;
- hospitalizacija sa visoke rizične životinje - intenzivni monitoring.