# Google Play: release checklist (nacrt, preporuka za ljudski pregled)

Nije pravni ni compliance zaključak. Data Safety odgovori su izjave prema Googleu i traže potvrdu vlasnika/DPO.

## Odluke vlasnika koje blokiraju prvi upload
1. **applicationId** (predloženo `net.mojveterinar.mobile`, NEPOTVRĐENO): nakon prvog uploada se ne može promijeniti.
2. Developer račun i closed testing (aktuelna Play pravila provjeriti).
3. Potpisivanje: `android/key.properties` izvan repoa, Play App Signing.

## Build
- [ ] `flutter create` + `android_overlay` (README u `android_overlay/`).
- [ ] `flutter build appbundle --release --dart-define=API_BASE_URL=https://mojveterinar.net/api` (domena NEPOTVRĐENA).
- [ ] R8 uključen; probati release na uređaju (prijava, hitni ekran + poziv).
- [ ] `allowBackup=false`, `data_extraction_rules.xml`, `backup_rules.xml`.
- [ ] Verzija `1.0.0+1`, svaki upload BUILD + 1.

## Permisije
Samo `INTERNET`; `<queries>` za `tel:` (hitni poziv mora raditi, AGENTS.md pravilo 8). Lokacija se NE traži (koordinate se ne persistuju ni loguju).

## Politike
- [ ] URL politike privatnosti (tekst čeka advokata).
- [ ] Brisanje naloga: web URL `/vlasnik/zahtjev` postoji (PD-01); opcija unutar aplikacije nije građena.
