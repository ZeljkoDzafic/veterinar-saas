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

## Mjerljivi kriteriji

- Pilot demonstrira cijeli put od prijema do potpisa, izdavanja sažetka i nacrta računa na sintetičkim podacima.
- Dvije ordinacije prolaze pojedinačne testove zabrane čitanja i pisanja, uključujući direktnu DB provjeru s aplikacijskom ulogom.
- Dva konkurentna zahtjeva za isti obavezni resurs daju najviše jednu potvrdu.
- Ponovljeni potpis, dispatch, sync ili vanjska potvrda ostavljaju jednu poslovnu posljedicu po poslovnom ključu.
- Operativni ciljevi ostaju iz specifikacije 001. Pilot bilježi medijan vremena od prijema do završenog zapisa, udio duplih unosa, uspješnost objave sažetka i vrijeme regulatorne obrade u sandboxu. Ciljeve poboljšanja odrediti poslije mjerenja početnog stanja.
