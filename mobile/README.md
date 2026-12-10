# Veterinar-SAAS Mobile (Flutter)

Vlasnička mobilna aplikacija za Veterinar-SAAS platformu.

## Funkcionalnosti

- **Direktorijum** - Pretraga ordinacija po vrsti životinje, usluzi, lokaciji
- **Portal** - Pregled zdravstvene knjižice, vakcinacija, lijekova, nalaza
- **Hitna pomoć** - Brzi poziv, trijaža, geo-rutiranje
- **Saglasnosti** - Upravljanje pristankama za dijeljenje podataka
- **Certifikati** - Vakcinalni certifikati sa QR kodovima
- **Obavijesti** - Push, email, SMS, WhatsApp

## Tehnologije

- **Flutter 3.x** (Dart 3.x)
- **Riverpod** - State management
- **Dio** - HTTP klijent
- **GoRouter** - Navigacija
- **Flutter Secure Storage** - Sigurno skladištenje tokena
- **Geolocator** - Lokacijske usluge
- **QR Flutter** - QR kod generisanje/skeniranje

## Struktura

```
mobile/
├── lib/
│   ├── main.dart                 # Entry point
│   ├── app.dart                  # App konfiguracija
│   ├── config/                   # Konfiguracija (env, theme, routes)
│   ├── core/                     # Osnovne klase
│   │   ├── constants/            # Konstante
│   │   ├── errors/               # Error handling
│   │   ├── utils/                # Utility funkcije
│   │   └── localization/         # Lokalizacija (7 jezika)
│   ├── data/                     # Data layer
│   │   ├── models/               # Modeli (Owner, Animal, Appointment, Vaccination, etc.)
│   │   ├── repositories/         # Repository implementacije
│   │   ├── datasources/          # API, local storage
│   │   └── services/             # Servisi (auth, storage, notifications)
│   ├── domain/                   # Domain layer
│   │   ├── entities/             # Entiteti
│   │   ├── repositories/         # Repository interfejsi
│   │   └── usecases/             # Use case-i
│   ├── presentation/             # UI layer
│   │   ├── screens/              # Ekrani
│   │   │   ├── directory/        # Javni direktorijum
│   │   │   ├── portal/           # Vlasnički portal
│   │   │   ├── emergency/        # Hitna pomoć
│   │   │   ├── settings/         # Postavke
│   │   │   └── auth/             # Autentifikacija
│   │   ├── widgets/              # Zajednički widgeti
│   │   ├── providers/            # Riverpod provideri
│   │   └── theme/                # Tema (svjetla/tamna)
│   └── l10n/                     # Generisane lokalizacije
├── assets/                       # Slike, ikone, fontovi
├── test/                         # Unit/Widget testovi
├── integration_test/             # Integration testovi
├── pubspec.yaml
└── README.md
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

Kreiraj `.env` fajl u `mobile/` root-u:

```env
API_BASE_URL=http://localhost:8000/api/public
API_TIMEOUT=30000
ENABLE_LOGGING=true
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

## Arhitektura (Clean Architecture)

```
Presentation (Widgets, Providers)
    ↓
Domain (Entities, Repositories, UseCases)
    ↓
Data (Models, Repositories, DataSources)
```

- **Entities** - Čisti Dart klase bez zavisnosti
- **Repositories** - Apstraktni interfejsi u domain, implementacije u data
- **UseCases** - Poslovna logika, jedan po funkcionalnosti
- **Providers** - Riverpod za state management
- **Models** - DTO-i sa JSON serializacijom

## API Klijent

Koristi Dio sa:
- Interceptorima za auth token (Sanctum)
- Retry logikom
- Offline-first pristup (Hive lokalno skladište)
- Sinkronizacija kada je online

## Sigurnost

- Tokeni u Flutter Secure Storage
- Certificate pinning (opciono)
- Biometrijska autentifikacija (opciono)
- Auto-logout na isteku tokena