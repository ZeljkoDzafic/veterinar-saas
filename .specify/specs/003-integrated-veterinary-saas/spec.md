# Specifikacija 003 — Integrisani veterinarski SaaS

Status: spremno za razradu implementacije po karticama. Pilot i produkcija imaju zasebne kriterije prihvata.

[Plan](plan.md) · [Model podataka](data-model.md) · [Zadaci](tasks.md) · [Ugovori integracija](contracts/integration.md) · [Kriteriji isporuke](checklists/release.md) · [Lokalna provjera](quickstart.md)

## Cilj i opseg

Veterinar jednom evidentira obavljenu uslugu. Ordinacija iz tog unosa izvodi stavke računa i potvrđeni utrošak, vlasnik dobija odobreni sažetak i podsjetnik, komora upravlja stručnim registrom, a nadležna institucija prima propisanu projekciju podataka. Javni direktorijum i hitna pomoć ostaju zasebni ulazi u sistem.

Pilot pokriva 1–2 ordinacije, male životinje i sintetičke podatke u razvoju i stagingu. Gazdinstva i terenski rad su naredna cjelina. Komora i ministarstvo imaju nezavisne institucionalne tokove. Očekivane tržišne prednosti, cijene konkurenata i uštede vremena tretiraju se kao hipoteze za validaciju.

## Akteri i prava

| Akter | Dozvoljena radnja | Granica |
|---|---|---|
| Recepcija | Evidencija klijenta, zakazivanje i prijem | Aktivno članstvo u ordinaciji i dodijeljena dozvola |
| Veterinar | Pregled, potpis, dopuna, izdavanje odobrenog sažetka | Aktivno članstvo, klinička dozvola i važeća licenca prema pravilima rada |
| Tehničar | Dodijeljeni unos mjerenja i utroška | Evidentiran autor i odvojena dozvola za potpis |
| Blagajnik / apoteka | Račun, naplata, izdavanje i storno u okviru uloge | Minimalni podaci o usluzi i klijentu, bez pristupa anamnezi po osnovu te uloge |
| Vlasnik / staratelj | Objavljeni podaci povezanih životinja, zakazivanje, saglasnost ako je ovlašten | Aktivno dokumentovano pravo nad životinjom i svrha pristupa |
| Druga ordinacija | Čitanje izabranih kategorija izvornog kartona | Aktivni `consent_grant` za izvor, primaoca, životinju, kategoriju i svrhu |
| Komora | Licenca, akreditacija, CPD i odobrene zbirne statistike | Institucija, jurisdikcija i dodijeljena dužnost |
| Ministarstvo / inspekcija | Odobreni izvještaji i zakonski odobrena polja predmeta | Mandat, jurisdikcija, svrha i evidencija uvida |
| Platform administrator | Tehnička administracija i provjera konfiguracije | Odvojena uloga uz MFA, bez implicitnog čitanja kliničkih podataka |
| Javnost | Objavljene ordinacije, kontakt i hitna pomoć | Dozvoljena javna polja |

## Prioritet i veza s postojećim specifikacijama

| Prioritet | Opseg | Izvor |
|---|---|---|
| P0 pilot | Izolacija, karton ordinacije, prijem, termini, klinički zapis, vakcinacija, račun kao nacrt, objava vlasniku i hitni kontakt | 001 T003–T005, T105, T201–T205, T401–T402, T501, T601–T604, T901–T905, T1202/T1204; 002 VX-01/VX-02/VX-03/VX-06/VX-07 |
| P1 operativa | Lager i izdavanje, gazdinstva, karenca, uređaji i offline sinhronizacija, obavijesti, fiskalni sandbox | 001 T502/T504, T701–T704, T801–T804, T1301–T1307, T1504; 002 VX-04/VX-08/VX-10 |
| P2 institucije | Licenca i CPD, regulatorni predmeti i agregati, odobrene državne integracije | 001 T107–T110, T1501/T1505; novi ugovori jurisdikcije |
| P3 kopilot | Diktiranje, strukturisanje nacrta i pretraga odobrenih stručnih izvora | 001 T1102–T1105; zasebno odobrenje obrade |

P0 oznaka ne odobrava pristup kliničkim podacima niti zamjenjuje obavezne testove. Nema automatskog spajanja identiteta, tihe fiskalizacije, neodobrene prijave instituciji ni promjene potpisanog zapisa.

## Scenariji i funkcionalni zahtjevi

### VS-01 — Prijem i identitet (pilot)

Recepcija pronalazi ili upisuje vlasnika i životinju, pa otvara karton svoje ordinacije. Mikročip ili oznaka predlaže provjeru identiteta. Ovlaštena osoba rješava kolizije i bilježi razlog povezivanja. Pretraga u drugoj ordinaciji ne izlaže alergije, vakcinalni status ni podatke o prethodnim posjetama. Izmjena vlasništva zatvara postojeću vezu i otvara novu bez promjene autora i vlasništva nad historijskim zapisima.

### VS-02 — Od termina do kliničkog potpisa (pilot)

Recepcija zakazuje uslugu, potvrda rezerviše sve obavezne resurse u jednoj transakciji, a pregled može početi i za walk-in prijem. Veterinar unosi SOAP, strukturirani nalaz i vakcinaciju sa serijom. Potpis zamrzava verziju. Korekcija čuva original i navodi autora, razlog, vrijeme i `supersedes_id`. Zatvaranje lokacije stavlja pogođene termine na listu za obradu. Hitni kontakt je dostupan prije prijave i zakazivanja.

### VS-03 — Račun, lager i objava (pilot / operativa)

Potvrđena usluga priprema nacrt računa. Ovlašteno osoblje potvrđuje stvarni utrošak i seriju. Zaliha i namjenski zapis utroška postaju trajni u istoj transakciji. Ponovljen događaj daje isti rezultat. Nakon odobrene objave vlasnik dobija sažetak i planirane podsjetnike kroz odobrene kanale. Fiskalni status slijedi potvrdu adaptera, a ne sam klinički potpis. Storno koristi kompenzacioni unos.

### VS-04 — Portal i prenosivost (pilot / portal)

Vlasnik potvrđuje identitet, vidi odobrenu projekciju i bira termin. Jednokratni izazov veže odobrenje za primaoca, svrhu, kategorije i vrijeme isteka. Opoziv trenutno blokira novo čitanje; zakašnjeli poslovi ponovo provjeravaju dozvolu. QR verifikacija potvrđuje autentičnost pojedinačnog objavljenog certifikata uz minimalan odgovor. QR za dijeljenje ima poseban namjenski, kratkotrajan pristup.

### VS-05 — Gazdinstvo, terapija i karenca (operativa)

Ovlašteni veterinar veže životinju ili grupu za gazdinstvo i evidentira primjenu odabranog proizvoda. Karenca čuva verziju izvora pravila i zaseban rok po vrsti proizvoda životinjskog porijekla. Konfliktna, nedostajuća ili neodobrena vrijednost ide na stručnu provjeru. Portal prikazuje potvrđene rokove. Novi tretman ili ispravka pokreće preračun, uz historiju prethodnih odluka.

### VS-06 — Terenski unos bez mreže (operativa)

Veterinar na dodijeljenom uređaju preuzima minimalni, vremenski ograničen skup gazdinstava, životinja i zalihe vozila. Offline nastaje lokalni nacrt sa UUID-om i vremenom nastanka. Server ponovo provjerava članstvo, licencu, verzije i stanje zaliha pri sinhronizaciji. Stale verzija, nedostupan lot ili opozvan uređaj sprečavaju tranziciju. Veterinar vidi status i rješava konflikt prije potpisa; prekid mreže ne proizvodi duplikate.

### VS-07 — Klinički kopilot (po odobrenju)

Veterinar bira diktiranje. Asinhrona obrada vraća nacrt, označava nejasne dijelove i ostavlja autoru pregled i potvrdu. AI ne potvrđuje dijagnozu, dozu, račun, lager ni regulatornu prijavu. Kvar obrade ostavlja ručni tok dostupan. Obrada kliničkih podataka traži zasebno odobren model pristupa, dobavljača, svrhe i roka čuvanja. Zdravstveni podaci ne služe za trening. Pretraga stručnog sadržaja počinje od odobrenih izvora i izolovanih projekcija.

### VS-08 — Licenca i CPD (institucije)

Ovlašteno lice komore objavljuje akreditovanu edukaciju, verifikuje prisustvo i evidentira bodove. QR prijava na događaj je dokaz za provjeru s jednokratnim upisom po učesniku. Licenca mijenja status nakon ovlaštene odluke ili primjene formalno odobrenog pravila. Ordinacija vidi relevantan status i datum važenja. Ispravke bodova i statusa imaju obrazloženje i audit.

### VS-09 — Regulatorni izvještaji (institucije)

Potpis verzije sa odgovarajućim kodom priprema predmet prema verzioniranom pravilu jurisdikcije. Potvrđeni podatak se pretvara u minimalni obrazac, šalje preko odobrenog kanala i čuva potvrdu prijema. Pozicija vlasnika ili životinje se ne prikuplja za ovu funkciju. Mape i AMR izvještaji koriste dozvoljene prostorne agregate i kontrolišu male grupe. Kretanje, promet i vakcinalni izvještaji imaju zasebne ugovore i provjere. Institucionalni uvid u konkretan predmet zahtijeva dokumentovan osnov i pristup samo odobrenim poljima.

## Edge cases i očekivano ponašanje

| Slučaj | Očekivani ishod |
|---|---|
| Vlasnik nema email, smartphone ili kanal za OTP | Ordinacija može raditi uz evidentiran alternativni postupak. Portal i cross-tenant grant ostaju nedostupni dok se identitet ne potvrdi prihvaćenim postupkom. |
| Životinja nema čip ili ima duplu/konfliktnu oznaku | Otvara se karton bez prisilnog globalnog spajanja. Konflikt ide ovlaštenom licu na pregled sa zabilježenim razlogom. |
| Promjena vlasnika ili starateljstva | Novi odnos ima početak i dokaz ovlaštenja. Historijski pregled ostaje povezan s tadašnjim vlasnikom i izvornom ordinacijom. Stari portal pristup se ponovo provjerava. |
| Veterinar napusti ordinaciju ili mu licenca istekne | Novi klinički rad se blokira prema pravilima jurisdikcije. Historijski autor i potpis se čuvaju. |
| Saglasnost se opozove tokom otvorene sesije ili slanja | Sljedeći zahtjev i svaki odgođeni posao ponovo provjeravaju grant. Ne izdaje se novi sadržaj ni signed URL poslije opoziva. |
| Termin prelazi DST, ponoć, radno vrijeme ili zatvaranje | Vrijeme se čuva u UTC i prikazuje u zoni lokacije. Važe booking constraint i eksplicitni reschedule tok. Potvrđeni termin se ne otkazuje tiho. |
| Obavezna prostorija ili oprema postane nedostupna pri potvrdi | Transakcija ne potvrđuje termin i oslobađa sve djelimične rezervacije. |
| Serija je istekla, povučena ili nema dovoljno zalihe | Utrošak se blokira ili šalje ovlaštenoj provjeri prema tipu događaja. Ne prikazuje se negativna zaliha. Poziv serije omogućava listu relevantnih zapisa bez širenja pristupa. |
| Vanjski sistem timeouta nakon slanja | Isporuka ostaje neizvjesna i provjerava se status sa stabilnim poslovnim ključem prije retryja. Nema duplog računa ili prijave. |
| Uređaj radi offline, verzija podataka zastari ili uređaj bude opozvan | Lokalni unos ostaje nacrt. Server prijavljuje konflikt ili odbija sync. Nema automatskog potpisa, spajanja ili utroška. |
| Nema odobrenog pravila karence ili regulatornog šifarnika | Sistem ne izračunava potvrđeni rok niti šalje službenu prijavu. Potrebna je stručna ili institucionalna odluka uz izvor i verziju. |
| AI usluga nije dostupna ili vraća nejasan sadržaj | Ručni tok ostaje raspoloživ. Rezultat je označen kao nepotvrđen nacrt i ne pokreće dozu, nalog, račun ni izvještaj. |
| Inspektor traži konkretan karton | Pristup ide kroz dokumentovan mandat, jurisdikciju, svrhu i odobrene polja. Uvid i izvoz se evidentiraju. |

## Acceptance scenariji po akteru

### Vlasnik ili staratelj

- Daje/oduzima grant samo za životinju nad kojom ima važeće ovlaštenje. Grant za jednu ordinaciju i kategoriju ne otvara druge kategorije ili izvore.
- Vidi samo objavljene zapise, razumije status nepotvrđenog nacrta i može zatražiti termin bez pristupa internim bilješkama.
- Opoziv sprečava novi pristup odmah. Već izdati dokumenti ostaju zabilježeni kao ranije isporučeni, bez mogućnosti kreiranja novog linka.
- Vlasnik bez portala ne sprečava klinički prijem ili hitni kontakt.

### Ordinacija i veterinarsko osoblje

- Recepcija vidi raspored i minimum podataka potrebnih za prijem. Blagajnik vidi obračun, ali ne SOAP anamnezu.
- Veterinar može potpisati samo dok ima odgovarajuće aktivno članstvo i ovlaštenje. Potpisana verzija ostaje nepromjenjiva kroz UI i direktni pokušaj izmjene.
- Potvrda termina zahtijeva sve obavezne resurse. Test sa dva istovremena zahtjeva potvrđuje najviše jedan termin.
- Evidentiranje kliničkog nalaza može pripremiti nacrt računa, ali stvarni utrošak i fiskalni status nastaju tek kroz ovlaštenu potvrdu i adapter.
- Karton ordinacije A ne može se pročitati niti promijeniti iz konteksta B, uključujući eksport, pretragu, job i dokument link.

### Komora

- Ovlašteno lice upisuje edukaciju, provjerava učesnika i jednom evidentira bodove po paru događaj/učesnik.
- Ponovljeni QR sken ne duplira bodove. Ispravka čuva prethodnu vrijednost, autora, vrijeme i razlog.
- Bodovi ne produžavaju licencu sami po sebi, osim ako formalno definisano pravilo i nadležna odluka to dopuštaju.
- Komora vidi podatke veterinara i statistike potrebne za mandat. Nema implicitnog uvida u kliničke zapise vlasnika.

### Ministarstvo ili inspekcija

- Pravilo izvještaja ima jurisdikciju, važeći period, izvor, obavezna polja i verziju prije aktivacije.
- Prijava se šalje tek nakon potrebnog kliničkog potpisa i provjere ovlaštenja. Odbijanje i tehnički kvar imaju odvojene statuse.
- Uvid u konkretan predmet bilježi službenika, pravni osnov, svrhu, skup polja i vrijeme. Izvoz prolazi istu autorizaciju kao čitanje.
- Agregat krije male grupe prema unaprijed definisanoj granici. Ne uključuje koordinate vlasnika ili životinje niti omogućava rekonstrukciju pojedinca iz rijetke kombinacije.
- Bez potvrđenog sandbox ugovora integracija ne šalje produkcijski sadržaj.

## Mjerljivi kriteriji

- Pilot demonstrira cijeli put od prijema do potpisa, izdavanja sažetka i nacrta računa na sintetičkim podacima.
- Dvije ordinacije prolaze pojedinačne testove zabrane čitanja i pisanja, uključujući direktnu DB provjeru s aplikacijskom ulogom.
- Dva konkurentna zahtjeva za isti obavezni resurs daju najviše jednu potvrdu.
- Ponovljeni potpis, dispatch, sync ili vanjska potvrda ostavljaju jednu poslovnu posljedicu po poslovnom ključu.
- Operativni ciljevi ostaju iz specifikacije 001. Pilot bilježi medijan vremena od prijema do završenog zapisa, udio duplih unosa, uspješnost objave sažetka i vrijeme regulatorne obrade u sandboxu. Ciljeve poboljšanja odrediti poslije mjerenja početnog stanja.
