# Veterinar-SAAS Mobile (Flutter)

Vlasnička mobilna aplikacija za Veterinar-SAAS platformu.

## Funkcionalnosti

Prijava vlasnika je jednokratni kod (SMS) na `/portal/auth/otp/*`; token ide u sigurno skladište uređaja.
Direktorijum i hitna pomoć rade i bez prijave. Tabovi portala se prilagođavaju tipu vlasnika koji se izvodi iz podataka
(ima li gazdinstava i/ili ljubimaca):

- **Ljubimci**: ID kartica ljubimca (silueta, mikročip, starost, težina), vakcinacije, dehelmintizacije, historija težine, lijekovi
- **Termini**: nadolazeći i prošli, otkazivanje (server odlučuje o roku), dodavanje u kalendar (ICS)
- **Dokumenti**: preuzimanje i otvaranje (PDF)
- **Gazdinstva**: stada, grla (usne markice), zdravstveni događaji stada, reprodukcija
- **Karence**: meso / mlijeko / jaja sa danima do isteka; uvijek uz napomenu "pomoć, ne pravni savjet"
- **Uzorci**: lista i detalj, status, rezultati sa referentnim vrijednostima i zastavicama (N/H/L/HH/LL/A/P), napomena veterinara, PDF nalaz
- **Podsjetnici** i **obavještenja** (in-app lista; označavanje pročitanim)
- **Push**: registracija uređaja na `POST /portal/devices` iza `--dart-define=PUSH_ENABLED=true`. Aplikacija NEMA Firebase zavisnost ni ključeve;
  dok vlasnik proizvoda ne dostavi `google-services.json` / APNs ključ i ne napiše `PushTokenSource` (vidi `lib/push/push_registration.dart`),
  registracija se ne pokušava, a obavještenja se vide u aplikaciji.
- **Saglasnosti**: pregled i opoziv dijeljenja kartona (Postavke)

Dizajn: šumsko zelena + pješčana, zaobljeno, Quicksand (naslovi) + Figtree (tekst) iz `assets/fonts`, linijske siluete (`lib/widgets/animal_silhouette.dart`).
Jezici: bs (zadano, latinica) i en (`lib/l10n/*.arb`). U UI-ju je uvijek "termin", nikad "čas".

## Tehnologije

Flutter 3.x, `http`, `flutter_secure_storage`, `path_provider` + `open_filex` (PDF/ICS u privremeni direktorij), `url_launcher`.
Stanje: `ChangeNotifier` (`PortalSession`) i `OwnerScope` (InheritedWidget); bez dodatnih state-management paketa.

## Struktura

```
mobile/lib/
├── api/        veterinarian_api.dart (javni), portal_api.dart (prijava + autentifikovani portal klijent)
├── models/     JSON modeli prema stvarnom odgovoru servera (tolerantno parsiranje)
├── session/    PortalSession + TokenStore
├── push/       PushRegistrar (iza flaga), PushTokenSource
├── screens/    directory, emergency, portal_screen (gate) i portal/* (tabovi i detalji)
├── widgets/    PetIdCard, siluete, DateRibbon, WithdrawalCard, AsyncSection, OwnerScope
└── l10n/       ARB prevodi
```

## Instalacija

```bash
cd mobile

# Instaliraj zavisnosti
flutter create --org net.mojveterinar --project-name veterinarian_saas_mobile --platforms android,ios .   # platform folders are generated, not committed
rm -f test/widget_test.dart                                  # template test, not ours
flutter pub get
flutter gen-l10n
flutter analyze --fatal-infos
flutter test

# Generiši kod (localization, freezed, etc.)
flutter pub run build_runner build --delete-conflicting-outputs

# Pokreni
flutter run
```

## Konfiguracija

Build-time varijable (`--dart-define`), bez tajni u repou:

```
# flutter run --dart-define=API_BASE_URL=https://api.example/api --dart-define=PUSH_ENABLED=false
API_BASE_URL=http://localhost:8000/api
```

## Lokalizacija

Podržani jezici: **bs, sr, sr-Cyrl, hr, sl, mk, en**

Dodavanje novog stringa:
1. Dodaj u `lib/core/localization/app_{lang}.arb`
2. Pokreni `flutter gen-l10n`

## Testiranje

```bash
# Unit testovi
flutter test

# Integration testovi
flutter test integration_test/

# Coverage
flutter test --coverage
genhtml coverage/lcov.info -o coverage/html
```

## Build

```bash
# Android
flutter build apk --release
flutter build appbundle --release

# iOS
flutter build ios --release

# Web
flutter build web --release
```

## CI/CD

GitHub Actions workflow u `.github/workflows/mobile.yml` pokreće:
- Analizu koda (dart analyze)
- Testove
- Build za Android/iOS
- Deploy na TestFlight/Play Console
