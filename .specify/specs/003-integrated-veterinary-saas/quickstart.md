# Lokalna provjera i demonstracija pilota

Pokretati iz root-a repozitorija uz lokalnu konfiguraciju iz `.env.example` i `platform/.env.example`. Koristiti samo sintetičke podatke. Inicijalizaciju Laravel zavisnosti, ključa i baze opisuje [README repozitorija](../../../README.md).

```sh
docker compose up -d --build --wait
docker compose top app worker scheduler
docker compose exec -T app php artisan horizon:status
docker compose exec -T app php artisan test
```

Zadani lokalni HTTP port aplikacije je 8080, a Mailpit UI je na 18025. Promjene host portova iz lokalne konfiguracije imaju prednost.

## Demonstracija nakon implementacije kartica pilota

1. Kreirati dvije ordinacije, po jednog veterinara, recepciju i odvojene članove. Postaviti uslugu s obaveznom prostorijom i veterinarom.
2. Kreirati vlasnika i životinju u ordinaciji A. U B otvoriti drugi karton iste životinje kroz verifikovanu vezu. Potvrditi izolaciju historije.
3. U A zakazati pregled. Drugi paralelni zahtjev za isti termin i prostoriju završava konfliktom.
4. U A evidentirati pregled, SOAP i vakcinaciju sa serijom. Potpisati i ispraviti grešku novom verzijom. Usporediti obje verzije.
5. Potvrditi utrošak lota i nacrt računa. Ponoviti poslovni događaj i provjeriti da stanje i broj zapisa ostaju isti.
6. Kao vlasnik otvoriti odobreni sažetak. Dodijeliti B pristup samo jednoj kategoriji. Opozvati i ponoviti zahtjev. Provjeriti audit i zabranu izmjene u B.
7. Kao gost otvoriti hitni kontakt bez autentifikacije. Provjeriti da javna pretraga i QR verifikacija vraćaju samo ugovorena polja.

Sačuvati verziju aplikacije, rezultat svakog koraka i tehničke identifikatore testnih zapisa. [Kriteriji isporuke](checklists/release.md) određuju šta pripada dokazu spremnosti.
