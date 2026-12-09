import 'package:flutter/material.dart';
import 'l10n/app_localizations.dart';

/// Rješava locale za aplikaciju na osnovu:
/// 1. Korisnikova spremljena postavka (SharedPreferences) - ako je postavljena
/// 2. Sistemska postavka uređaja
/// 3. Fallback na bosanski (latinica)
///
/// Nikad ne pada na engleski kao fallback.
Locale? resolveAppLocale(Locale? deviceLocale, Iterable<Locale> supportedLocales) {
  // Ako uređaj nema locale, koristi fallback
  if (deviceLocale == null) {
    return const Locale('bs');
  }

  // Provjeri da li je locale uređaja podržan (bez obzira na script)
  final String deviceLanguageCode = deviceLocale.languageCode;
  final String? deviceScriptCode = deviceLocale.scriptCode;
  final String? deviceCountryCode = deviceLocale.countryCode;

  // Prvo traži potpuno podudaranje (language + script + country)
  for (final Locale supported in supportedLocales) {
    if (supported.languageCode == deviceLanguageCode &&
        supported.scriptCode == deviceScriptCode &&
        supported.countryCode == deviceCountryCode) {
      return supported;
    }
  }

  // Zatim traži podudaranje language + script (bez country)
  if (deviceScriptCode != null) {
    for (final Locale supported in supportedLocales) {
      if (supported.languageCode == deviceLanguageCode &&
          supported.scriptCode == deviceScriptCode) {
        return supported;
      }
    }
  }

  // Na kraju traži samo po languageCode
  for (final Locale supported in supportedLocales) {
    if (supported.languageCode == deviceLanguageCode) {
      return supported;
    }
  }

  // Fallback: bosanski latinica
  return const Locale('bs');
}

/// Konstanta za fallback locale (isti kao u SetUiLocale middleware-u na platformi).
const Locale fallbackLocale = Locale('bs');