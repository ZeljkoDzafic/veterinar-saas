# Android hardening (overlay)

Platformski folderi se generišu (`flutter create .`) i nisu u repou. Ovaj overlay sadrži ručne dopune iz dental-saas (PR #27) i primjenjuje se POSLIJE generisanja. NIJE verifikovano buildom (nema Flutter SDK-a u ovom okruženju).

```bash
cd mobile
flutter create --org net.mojveterinar --project-name veterinarian_saas_mobile --platforms android,ios .
cp -R android_overlay/app/. android/app/      # manifest, backup_rules, data_extraction_rules, proguard-rules
```

Zatim u `android/app/build.gradle.kts` (blok `buildTypes.release`):
`isMinifyEnabled = true`, `isShrinkResources = true`, `proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")`, i `applicationId` (ODLUKA VLASNIKA, vidi PLAY_RELEASE_CHECKLIST.md).
Adaptive ikona (`mipmap-anydpi-v26`) generisati iz brenda (forest green + sand); nije urađeno.
Verzija ostaje `1.0.0+1` (pubspec.yaml).
