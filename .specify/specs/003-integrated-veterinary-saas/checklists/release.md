# Kriteriji isporuke

## Prije početka implementacije

- [ ] Kartica ima scenario, autorizaciju, podatke, audit, acceptance i migraciju.
- [ ] Poznate razlike između šeme, koda i ugovora imaju vlasnika i slijed popravki.
- [ ] Potvrđeni su prioritet i opseg paketa.

## Prije pilota

- [ ] Testovi prolaze kroz Filament i API, uključujući napad sa tuđim ID-om i DB provjeru bez zaobilaženja RLS-a.
- [ ] Prolaze konkurentni booking, nepromjenjivost potpisa i append-only audit.
- [ ] OTP, opoziv granta, hitni telefon i QR provjereni su kroz normalne korisničke ulaze.
- [ ] Lokacija vlasnika i životinje, anamneza, token i signed URL izostavljeni su iz aplikacijskih logova.
- [ ] Sintetički scenario koristi dvije ordinacije, jednu zajedničku životinju i razdvojene kliničke zapise.
- [ ] Pint, PHPStan, PHPUnit i schema drift imaju zabilježen ishod. Restore i migracija probani su na sintetičkoj kopiji.
- [ ] Potvrđeni su opseg pilot ordinacija, mjerenja i odgovorna osoba za prijavu incidenta.

## Prije aktivacije dodatnog modula

- [ ] Karenca ima potvrđen katalog i test s nepoznatom verzijom pravila.
- [ ] Offline provjera uključuje opozvan uređaj, dupli paket i nedostatak zalihe.
- [ ] AI obrada ima odobrenu svrhu, dobavljača, rok čuvanja i ručnu potvrdu kliničara.
- [ ] Institucijska integracija ima dokaz ovlaštenja, testne podatke, odobrenu projekciju, nadležnog primaoca i postupak ispravke.
- [ ] Fiskalni adapter ima sandbox dokaz i postupak provjere nakon timeouta.
