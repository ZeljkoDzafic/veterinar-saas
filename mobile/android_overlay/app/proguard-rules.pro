# R8/ProGuard pravila za release build (isMinifyEnabled=true u build.gradle.kts).
# Flutter Gradle plugin sam dodaje pravila za Flutter engine i registraciju plugina; ovdje su samo
# dopune za biblioteke koje bi inace rusile R8 ("Missing class") ili bile previse agresivno
# uklonjene. VERIFIKUJ svaki put poslije dodavanja plugina: `flutter build appbundle --flavor
# patient --release` + rucni test prijave (secure storage) i hitnog ekrana na release buildu.

# Flutter embedding referencira Play Core (deferred components) koji aplikacija ne koristi.
-dontwarn com.google.android.play.core.**

# flutter_secure_storage -> androidx.security.crypto -> Tink: anotacije koje nisu u runtime-u.
-dontwarn com.google.errorprone.annotations.**
-dontwarn javax.annotation.**
-dontwarn javax.annotation.concurrent.**
-keep class com.google.crypto.tink.** { *; }
